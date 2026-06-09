import cv2
import numpy as np
import mediapipe as mp

class LivenessService:
    def __init__(self):
        # MediaPipe Face Mesh — refine_landmarks=True enables iris + refined mouth points
        self.mp_face_mesh = mp.solutions.face_mesh
        self.face_mesh = self.mp_face_mesh.FaceMesh(
            static_image_mode=False,
            max_num_faces=1,
            refine_landmarks=True,       # Required for accurate EAR & smile detection
            min_detection_confidence=0.5,
            min_tracking_confidence=0.5
        )
        # Internal processing resolution (speed vs accuracy trade-off)
        self.PROCESS_WIDTH  = 320
        self.PROCESS_HEIGHT = 240

        # ── EAR landmark indices (MediaPipe 468-point mesh) ──────────────────
        # Left eye:  P1=159, P2=145, P3=158, P4=153, P5=160, P6=144  (horizontal: 33,133)
        # Right eye: P1=386, P2=374, P3=385, P4=380, P5=387, P6=373  (horizontal: 362,263)
        self.LEFT_EYE_EAR  = [159, 145, 158, 153, 160, 144]
        self.RIGHT_EYE_EAR = [386, 374, 385, 380, 387, 373]
        self.LEFT_EYE_H    = [33, 133]
        self.RIGHT_EYE_H   = [362, 263]

        # ── Head-pose reference points (3-D model + 2-D projection) ──────────
        # Nose tip=1, Chin=152, Left eye L=263, Right eye L=33, L mouth=287, R mouth=57
        self.HEAD_POSE_3D = np.array([
            (0.0,    0.0,    0.0),    # Nose tip
            (0.0,   -330.0, -65.0),   # Chin
            (-225.0, 170.0, -135.0),  # Left eye left corner
            (225.0,  170.0, -135.0),  # Right eye right corner
            (-150.0, -150.0, -125.0), # Left Mouth corner
            (150.0,  -150.0, -125.0), # Right Mouth corner
        ], dtype=np.float64)
        self.HEAD_POSE_LANDMARK_IDX = [1, 152, 263, 33, 287, 57]

        # ── Smile landmark indices ────────────────────────────────────────────
        # Outer mouth corners: 61 (left), 291 (right)
        # Left/right eye outer corners reuse LEFT_EYE_H[0]=33, RIGHT_EYE_H[1]=263
        # Inner lip center: top=13, bottom=14 (used for corner elevation bonus)
        self.SMILE_LIP_LEFT  = 61
        self.SMILE_LIP_RIGHT = 291
        self.SMILE_LIP_TOP   = 13    # inner upper lip center
        self.SMILE_LIP_BOT   = 14    # inner lower lip center
        # Eye landmarks for inter-ocular distance (stable reference)
        self.EYE_L_OUTER = 33        # left eye outer corner
        self.EYE_R_OUTER = 263       # right eye outer corner

    # ─────────────────────────── helpers ──────────────────────────────────────

    def _ear(self, landmarks, eye_indices, h_indices, w, h):
        """Eye Aspect Ratio: ratio of eye height to eye width."""
        def pt(idx):
            lm = landmarks[idx]
            return np.array([lm.x * w, lm.y * h])

        # Vertical distances
        A = np.linalg.norm(pt(eye_indices[0]) - pt(eye_indices[1]))
        B = np.linalg.norm(pt(eye_indices[2]) - pt(eye_indices[3]))
        C = np.linalg.norm(pt(eye_indices[4]) - pt(eye_indices[5]))
        # Horizontal distance
        D = np.linalg.norm(pt(h_indices[0]) - pt(h_indices[1]))
        if D < 1e-6:
            return 0.3
        return (A + B + C) / (3.0 * D)

    def _head_pose(self, landmarks, w, h):
        """Returns (yaw, pitch, roll) in degrees using solvePnP."""
        image_points = np.array([
            (landmarks[idx].x * w, landmarks[idx].y * h)
            for idx in self.HEAD_POSE_LANDMARK_IDX
        ], dtype=np.float64)

        focal   = w
        cam_mat = np.array([
            [focal, 0,     w / 2],
            [0,     focal, h / 2],
            [0,     0,     1    ]
        ], dtype=np.float64)
        dist = np.zeros((4, 1))

        success, rvec, tvec = cv2.solvePnP(
            self.HEAD_POSE_3D, image_points, cam_mat, dist,
            flags=cv2.SOLVEPNP_ITERATIVE
        )
        if not success:
            return 0.0, 0.0, 0.0

        rot_mat, _ = cv2.Rodrigues(rvec)
        # Decompose rotation matrix to Euler angles
        sy = np.sqrt(rot_mat[0, 0] ** 2 + rot_mat[1, 0] ** 2)
        singular = sy < 1e-6
        if not singular:
            roll  =  np.degrees(np.arctan2( rot_mat[2, 1], rot_mat[2, 2]))
            pitch =  np.degrees(np.arctan2(-rot_mat[2, 0], sy))
            yaw   =  np.degrees(np.arctan2( rot_mat[1, 0], rot_mat[0, 0]))
        else:
            roll  =  np.degrees(np.arctan2(-rot_mat[1, 2], rot_mat[1, 1]))
            pitch =  np.degrees(np.arctan2(-rot_mat[2, 0], sy))
            yaw   =  0.0
        return float(yaw), float(pitch), float(roll)

    def _smile_ratio(self, landmarks, w, h):
        """
        Smile metric using mouth-width / inter-ocular-distance ratio.

        When smiling the mouth corners stretch outward (even for closed-mouth
        smiles), making this ratio grow. It does NOT require the mouth to open.

        Typical values:
          Neutral face  →  ratio ≈ 0.90–1.05  →  smile_score ≈ 0.00–0.10
          Mild smile    →  ratio ≈ 1.10–1.20  →  smile_score ≈ 0.15–0.25
          Big smile     →  ratio ≈ 1.25–1.45  →  smile_score ≈ 0.30–0.50

        Returns a value in [0, ∞) — threshold in frontend: > 0.12
        """
        def pt(idx):
            lm = landmarks[idx]
            return np.array([lm.x * w, lm.y * h])

        # ── Primary: mouth width relative to eye span ──────────────────────────
        eye_dist  = np.linalg.norm(pt(self.EYE_L_OUTER) - pt(self.EYE_R_OUTER))
        mouth_w   = np.linalg.norm(pt(self.SMILE_LIP_LEFT) - pt(self.SMILE_LIP_RIGHT))

        if eye_dist < 1e-6:
            return 0.0

        # Normalised ratio: 1.0 = neutral, higher = wider smile
        moe = mouth_w / eye_dist
        # Subtract neutral baseline (0.90) so score starts near 0
        primary = max(0.0, moe - 0.90)

        # ── Bonus: corner elevation above lip midline (broad smile boost) ──────
        lip_top_y  = landmarks[self.SMILE_LIP_TOP].y * h
        lip_bot_y  = landmarks[self.SMILE_LIP_BOT].y * h
        lip_mid_y  = (lip_top_y + lip_bot_y) / 2.0
        lip_height = abs(lip_bot_y - lip_top_y) + 1e-6  # avoid /0

        left_elev  = lip_mid_y - landmarks[self.SMILE_LIP_LEFT].y  * h
        right_elev = lip_mid_y - landmarks[self.SMILE_LIP_RIGHT].y * h
        # Positive when corners are ABOVE the lip midline (= smile shape)
        corner_bonus = max(0.0, (left_elev + right_elev) / (2.0 * lip_height)) * 0.15

        return float(primary + corner_bonus)

    # ─────────────────────────── main API ─────────────────────────────────────

    def analyze_frame(self, img: np.ndarray) -> dict:
        """
        Analyzes a frame for liveness metrics used by the terminal challenge UI.

        Returns dict with:
          face_detected  : bool
          confidence     : float  0–1
          is_positioned  : bool
          ear            : float  Eye Aspect Ratio (< 0.25 → blink)
          yaw            : float  degrees left/right
          pitch          : float  degrees up/down
          smile_ratio    : float  (> 0.12 → smile detected)
          message        : str    guidance for user
        """
        small = cv2.resize(img, (self.PROCESS_WIDTH, self.PROCESS_HEIGHT),
                           interpolation=cv2.INTER_LINEAR)
        h, w = small.shape[:2]

        rgb     = cv2.cvtColor(small, cv2.COLOR_BGR2RGB)
        results = self.face_mesh.process(rgb)

        if not results.multi_face_landmarks:
            return {
                "face_detected":  False,
                "confidence":     0.0,
                "is_positioned":  False,
                "ear":            0.3,
                "yaw":            0.0,
                "pitch":          0.0,
                "smile_ratio":    0.0,
                "message":        "Wajah tidak terdeteksi. Pastikan pencahayaan cukup."
            }

        landmarks = results.multi_face_landmarks[0].landmark

        # ── Bounding box confidence ───────────────────────────────────────────
        xs = [lm.x for lm in landmarks]
        ys = [lm.y for lm in landmarks]
        x_min, x_max = min(xs), max(xs)
        y_min, y_max = min(ys), max(ys)

        face_w    = x_max - x_min
        face_h    = y_max - y_min
        face_area = face_w * face_h
        face_cx   = (x_min + x_max) / 2
        face_cy   = (y_min + y_max) / 2

        optimal_area  = 0.15
        confidence    = float(min(1.0, face_area / optimal_area))
        is_centered   = (0.20 < face_cx < 0.80) and (0.10 < face_cy < 0.90)
        is_large      = face_area >= 0.04
        is_positioned = is_centered and is_large and confidence >= 0.4

        # ── Compute biometric metrics ─────────────────────────────────────────
        left_ear  = self._ear(landmarks, self.LEFT_EYE_EAR,  self.LEFT_EYE_H,  w, h)
        right_ear = self._ear(landmarks, self.RIGHT_EYE_EAR, self.RIGHT_EYE_H, w, h)
        avg_ear   = (left_ear + right_ear) / 2.0

        yaw, pitch, roll = self._head_pose(landmarks, w, h)
        smile             = self._smile_ratio(landmarks, w, h)

        # ── Guidance message ─────────────────────────────────────────────────
        if not is_large:
            message = "Dekatkan wajah ke kamera."
        elif not is_centered:
            message = "Posisikan wajah di tengah lingkaran."
        else:
            message = "Wajah terdeteksi! Ikuti tantangan di panel kanan."

        return {
            "face_detected":  True,
            "confidence":     confidence,
            "is_positioned":  is_positioned,
            "face_area":      float(face_area),
            # Normalised bounding box [x1, y1, x2, y2] (0–1 relative to frame)
            # Used by frontend to determine if face is inside the guide ring
            "face_bbox":      [float(x_min), float(y_min), float(x_max), float(y_max)],
            "face_center":    [float(face_cx), float(face_cy)],
            "ear":            float(avg_ear),
            "yaw":            float(yaw),
            "pitch":          float(pitch),
            "smile_ratio":    float(smile),
            "message":        message
        }
