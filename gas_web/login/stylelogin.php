<style>
  /* ===== BASE ===== */
  html, body {
    margin: 0 !important;
    padding: 0 !important;
    min-height: 100%;
    background: #F7F5F3 !important;
    overflow-x: hidden;
    font-family: 'Inter', 'Segoe UI', sans-serif;
  }

  body {
    position: relative;
  }

  /* ===== PAGE DECORATION ===== */
  .login-page {
    position: relative;
    min-height: 100vh;
    isolation: isolate;
    overflow: hidden;
  }

  .login-blob {
    position: absolute;
    top: -140px;
    left: -160px;
    width: 380px;
    height: 380px;
    background: linear-gradient(135deg, #FF8C00, #FF5500);
    border-radius: 60% 40% 70% 30% / 50% 60% 40% 50%;
    opacity: 0.95;
    z-index: 0;
    pointer-events: none;
  }

  .login-wave {
    position: absolute;
    left: 0;
    right: 0;
    bottom: -200px;
    height: 220px;
    background: radial-gradient(circle at center, rgba(255, 140, 0, 0.08), rgba(255, 140, 0, 0.03) 40%, transparent 72%);
    pointer-events: none;
    z-index: 0;
  }

  /* ===== LAYOUT ===== */
  .login-container {
    position: relative;
    z-index: 1;
    display: flex;
    align-items: center;
    justify-content: space-between;
    min-height: 100vh;
    gap: 40px;
    padding: 24px 48px;
  }

  /* ===== LEFT PANEL ===== */
  .login-left {
    position: relative;
    flex: 1 1 auto;
    min-height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 24px;
    z-index: 1;
  }

  .login-left-pattern {
    position: absolute;
    top: 48px;
    right: 24px;
    width: 200px;
    height: 200px;
    background-image: radial-gradient(circle, rgba(255, 140, 0, 0.3) 1.5px, transparent 1.5px);
    background-size: 20px 20px;
    opacity: 0.8;
    pointer-events: none;
    z-index: 0;
  }

  .login-brand-visual {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 0px;
    position: relative;
    z-index: 2;
    text-align: center;
    max-width: 520px;
  }

  .login-heading {
    margin-top: 0;
    text-align: center;
    font-size: 26px;
    font-weight: 700;
    line-height: 1.35;
    color: #1F2937;
  }

  .login-heading-line1,
  .login-heading-line2 {
    display: block;
  }

  .login-heading-highlight {
    color: #FF7A00;
  }

  .login-features {
    display: flex;
    flex-direction: row;
    flex-wrap: nowrap;
    justify-content: space-between;
    gap: 24px;
    margin-top: 24px;
    width: 100%;
    max-width: 600px;
  }

  .login-feature-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    max-width: 180px;
  }

  .login-feature-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    background: rgba(255, 140, 0, 0.12);
    color: #FF7A00;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
  }

  .login-feature-text {
    display: flex;
    flex-direction: column;
  }

  .login-feature-text strong {
    font-size: 13px;
    color: #1F2937;
    margin-bottom: 2px;
  }

  .login-feature-text span {
    font-size: 12px;
    color: rgba(0,0,0,0.5);
    line-height: 1.4;
  }

  /* Logo floating animation */
  .login-left img {
    max-width: 78%;
    height: auto;
    display: inline-block;
    border-radius: 0 !important;
    background: transparent !important;
    box-shadow: none !important;
    animation: gas-logo-float 4s ease-in-out infinite;
    position: relative;
    z-index: 3;
    filter: drop-shadow(0 4px 20px rgba(0, 0, 0, 0.15));
    mix-blend-mode: multiply;
  }

  .login-tagline {
    color: rgba(40, 30, 20, 0.6);
    font-size: 14px;
    margin-top: 8px;
    text-align: center;
    letter-spacing: 0.3px;
    font-weight: 400;
  }

  @keyframes gas-logo-float {
    0%   { transform: translateY(0px) rotate(-0.3deg); }
    25%  { transform: translateY(-5px) rotate(0.2deg); }
    50%  { transform: translateY(-10px) rotate(0.4deg); }
    75%  { transform: translateY(-5px) rotate(0.2deg); }
    100% { transform: translateY(0px) rotate(-0.3deg); }
  }

  /* ===== RIGHT PANEL ===== */
  .login-right {
    flex: 0 0 auto;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    margin-left: auto;
    z-index: 2;
  }

  /* ===== LOGIN BOX ===== */
  .login-box {
    width: 100%;
    max-width: 480px;
    background: #ffffff;
    border-radius: 24px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.12) !important;
    padding: 48px;
    border: 1px solid rgba(0, 0, 0, 0.03);
  }

  .login-icon-badge {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    background: linear-gradient(135deg, #FF8C00, #FF5500);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 22px;
    margin-bottom: 16px;
    box-shadow: 0 8px 20px rgba(255, 140, 0, 0.3);
  }

  /* Brand badge */
  .login-brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #fff5ee;
    border: 1px solid #ffd4b3;
    border-radius: 20px;
    padding: 4px 14px;
    font-size: 12px;
    font-weight: 600;
    color: #ff6a00;
    margin-bottom: 24px;
    letter-spacing: 0.5px;
  }

  .login-brand::before {
    content: "";
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #ff6a00;
    display: inline-block;
  }

  /* Title */
  .login-title {
    font-size: 30px;
    font-weight: 800;
    color: #1a1a2e;
    line-height: 1.2;
    margin-bottom: 8px;
    letter-spacing: -0.5px;
  }

  .login-sub {
    color: #8a95a0;
    font-size: 14px;
    margin-bottom: 32px;
    font-weight: 400;
  }

  /* ===== FORM ELEMENTS ===== */
  .form-label {
    font-size: 13px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 6px;
  }

  .input-group {
    position: relative;
    margin-bottom: 16px;
  }

  .input-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #b0bac5;
    font-size: 15px;
    z-index: 5;
    pointer-events: none;
  }

  .form-control {
    height: 48px;
    padding-left: 42px !important;
    border: 1.5px solid #e8ecf0;
    border-radius: 10px;
    font-size: 14px;
    color: #1a1a2e;
    background: #fafbfc;
    transition: border-color 200ms ease, box-shadow 200ms ease, background 200ms ease;
    width: 100%;
  }

  .form-control:focus {
    outline: none;
    border-color: #ff7a00;
    background: #ffffff;
    box-shadow: 0 0 0 3px rgba(255, 122, 0, 0.12);
  }

  .form-control::placeholder {
    color: #c0c8d0;
    font-size: 13px;
  }

  /* Password toggle */
  .toggle-password {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #b0bac5;
    cursor: pointer;
    font-size: 15px;
    z-index: 5;
    transition: color 150ms;
  }

  .toggle-password:hover {
    color: #ff7a00;
  }

  /* ===== REMEMBER + FORGOT ===== */
  .login-options {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 24px;
    margin-top: 4px;
  }

  .remember {
    color: #6b7a80;
    font-size: 13px;
    display: flex;
    align-items: center;
    gap: 6px;
  }

  .remember input[type="checkbox"] {
    accent-color: #ff7a00;
    width: 15px;
    height: 15px;
    cursor: pointer;
  }

  .login-remember {
    accent-color: #ff7a00;
    width: 15px;
    height: 15px;
    cursor: pointer;
    margin-top: 0.15rem;
  }

  .login-box .form-check-label {
    color: #6b7a80;
    font-size: 13px;
  }

  .login-divider {
    display: flex;
    align-items: center;
    text-align: center;
    color: rgba(0,0,0,0.35);
    font-size: 13px;
    margin: 24px 0;
  }

  .login-divider::before,
  .login-divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid rgba(0,0,0,0.08);
  }

  .login-divider span {
    padding: 0 12px;
  }

  .login-ssl-badge {
    text-align: center;
    font-size: 13px;
    color: rgba(0,0,0,0.4);
    margin: 0;
  }

  .login-ssl-badge i {
    color: #FF8C00;
    margin-right: 4px;
  }

  .forgot-link {
    color: #ff6a00;
    font-weight: 600;
    font-size: 13px;
    text-decoration: none;
    transition: opacity 150ms;
  }

  .forgot-link:hover {
    opacity: 0.75;
    text-decoration: underline;
  }

  /* ===== LOGIN BUTTON ===== */
  .btn-login {
    width: 100%;
    height: 50px;
    background: linear-gradient(90deg, #ff8c00, #ff5500);
    border: none;
    color: #fff !important;
    font-weight: 700;
    font-size: 15px;
    border-radius: 12px;
    box-shadow: 0 8px 24px rgba(255, 106, 0, 0.30);
    transition: transform 180ms ease, box-shadow 180ms ease, opacity 180ms ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    letter-spacing: 0.3px;
  }

  .btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 32px rgba(255, 106, 0, 0.38);
    opacity: 0.95;
  }

  .btn-login:active {
    transform: translateY(1px);
    box-shadow: 0 4px 12px rgba(255, 106, 0, 0.25);
  }

  .btn-login * {
    color: #ffffff !important;
  }

  .login-divider {
    display: flex;
    align-items: center;
    text-align: center;
    color: rgba(0,0,0,0.35);
    font-size: 13px;
    margin: 24px 0;
  }

  .login-divider::before,
  .login-divider::after {
    content: '';
    flex: 1;
    border-bottom: 1px solid rgba(0,0,0,0.08);
  }

  .login-divider span {
    padding: 0 12px;
  }

  .login-ssl-badge {
    text-align: center;
    font-size: 13px;
    color: rgba(0,0,0,0.4);
    margin: 0;
  }

  .login-ssl-badge i {
    color: #FF8C00;
    margin-right: 4px;
  }

  /* Spinner */
  .btn-spinner {
    width: 18px;
    height: 18px;
    border: 3px solid rgba(255, 255, 255, 0.3);
    border-top-color: #ffffff;
    border-radius: 50%;
    animation: btn-spin 0.7s linear infinite;
    display: inline-block;
    flex-shrink: 0;
  }

  @keyframes btn-spin {
    to { transform: rotate(360deg); }
  }

  .btn-login.loading i.fa {
    display: none;
  }

  /* ===== COPYRIGHT ===== */
  .login-copyright {
    position: absolute;
    bottom: 20px;
    left: 0;
    right: 0;
    text-align: center;
    font-size: 12px;
    color: #b0bac5;
    font-weight: 400;
  }

  /* ===== RESPONSIVE ===== */
  @media (max-width: 900px) {
    .login-page { overflow: auto; }

    .login-container {
      display: block;
      padding: 20px;
    }

    .login-left {
      min-height: auto;
      padding: 36px 16px 16px;
    }

    .login-left-pattern {
      right: 10px;
      top: 18px;
      width: 140px;
      height: 140px;
    }

    .login-left img { max-width: 38%; }

    .login-features {
      flex-direction: column;
      align-items: center;
      gap: 20px;
      width: 100%;
      max-width: 100%;
    }

    .login-right {
      margin-top: 20px;
    }

    .login-box {
      padding: 32px 24px;
    }
  }

  @media (max-width: 480px) {
    .login-title { font-size: 24px; }
    .login-box { padding: 28px 18px; }
  }

  /* ===== LEGACY COMPAT ===== */
  .bd-placeholder-img { font-size: 1.125rem; text-anchor: middle; -webkit-user-select: none; -moz-user-select: none; user-select: none; }
  .btn-bd-primary {
    --bd-violet-bg: #FF4C00;
    --bd-violet-rgb: 112.520718, 44.062154, 249.437846;
    --bs-btn-font-weight: 600;
    --bs-btn-color: var(--bs-white);
    --bs-btn-bg: var(--bd-violet-bg);
    --bs-btn-border-color: var(--bd-violet-bg);
    --bs-btn-hover-color: var(--bs-white);
    --bs-btn-hover-bg: #FF4C00;
    --bs-btn-hover-border-color: #FF4C00;
    --bs-btn-focus-shadow-rgb: var(--bd-violet-rgb);
    --bs-btn-active-color: var(--bs-btn-hover-color);
    --bs-btn-active-bg: #FF4C00;
    --bs-btn-active-border-color: #FF4C00;
  }
</style>