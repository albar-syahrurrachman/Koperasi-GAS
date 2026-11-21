<style>
  /* ===== BASE ===== */
  html, body {
    margin: 0 !important;
    padding: 0 !important;
    height: 100% !important;
    width: 100% !important;
    background: #EFE7DE !important;
    overflow: hidden !important;
    font-family: 'Inter', 'Segoe UI', -apple-system, BlinkMacSystemFont, sans-serif;
  }

  body {
    position: relative;
    background: radial-gradient(circle at 10% 20%, #FFF5EC 0%, #EFE7DE 55%, #E5DDD3 100%) !important;
  }

  /* ===== PAGE WRAPPER ===== */
  .login-page {
    position: relative;
    height: 100vh;
    width: 100vw;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
    box-sizing: border-box;
    overflow: hidden;
  }

  /* ===== MASTER CARD (SEAMLESS UNIFIED DESIGN) ===== */
  .login-card-master {
    position: relative;
    z-index: 2;
    display: flex;
    width: 100%;
    max-width: 1220px;
    height: 86vh;
    max-height: 740px;
    min-height: 580px;
    background: #FFFFFF;
    border-radius: 28px;
    box-shadow: 0 20px 60px rgba(60, 35, 20, 0.08), 0 4px 16px rgba(0, 0, 0, 0.03);
    overflow: hidden;
    border: 1px solid rgba(255, 255, 255, 0.8);
  }

  /* ===== LEFT PANEL (ILLUSTRATION - 100% SEAMLESS & STATIC) ===== */
  .login-left {
    flex: 1 1 55%;
    background-color: #FDF7F0 !important; /* Warna persis sama dengan background gambar */
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 32px;
    position: relative;
    overflow: hidden;
  }

  .login-illustration-wrapper {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background-color: #FDF7F0 !important;
  }

  .login-illustration-img {
    max-width: 100%;
    max-height: 100%;
    width: auto;
    height: auto;
    object-fit: contain;
    border: none !important;
    box-shadow: none !important;
    border-radius: 0 !important;
    background: transparent !important;
    filter: none !important;
    /* GAMBAR DIAM TOTAL / STATIK (TIDAK BERGERAK SAAT HOVER) */
    transform: none !important;
    transition: none !important;
    pointer-events: none; /* Kursor tidak memicu animasi/event */
    user-select: none;
  }

  /* Pastikan tidak ada animasi hover sama sekali */
  .login-illustration-img:hover,
  .login-illustration-wrapper:hover,
  .login-left:hover {
    transform: none !important;
    box-shadow: none !important;
  }

  /* ===== RIGHT PANEL (FORM) ===== */
  .login-right {
    flex: 1 1 45%;
    background-color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 36px 48px;
    position: relative;
    overflow-y: auto;
  }

  .login-box {
    width: 100%;
    max-width: 400px;
    background: transparent;
    border: none;
    box-shadow: none !important;
    padding: 0;
  }

  .login-icon-badge {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #FF7A00, #FF5500);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 19px;
    margin-bottom: 12px;
    box-shadow: 0 6px 18px rgba(255, 95, 10, 0.25);
  }

  /* Brand badge */
  .login-brand {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #FFF5EE;
    border: 1px solid #FFD4B3;
    border-radius: 20px;
    padding: 3px 12px;
    font-size: 11.5px;
    font-weight: 600;
    color: #FF5F0A;
    margin-bottom: 14px;
    letter-spacing: 0.5px;
  }

  .login-brand::before {
    content: "";
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #FF5F0A;
    display: inline-block;
  }

  /* Title */
  .login-title {
    font-size: 26px;
    font-weight: 800;
    color: #1A1A2E;
    line-height: 1.25;
    margin-bottom: 6px;
    letter-spacing: -0.5px;
  }

  .login-sub {
    color: #8A95A0;
    font-size: 13.5px;
    margin-bottom: 22px;
    font-weight: 400;
  }

  /* ===== FORM ELEMENTS ===== */
  .form-label {
    font-size: 12.5px;
    font-weight: 600;
    color: #374151;
    margin-bottom: 5px;
  }

  .login-box .input-group {
    border: 1.5px solid #E8ECF0;
    border-radius: 12px;
    overflow: hidden;
    display: flex;
    align-items: center;
    background: #FAFBFC;
    transition: border-color 200ms ease, box-shadow 200ms ease, background 200ms ease;
  }

  .login-box .input-group:focus-within {
    border-color: #FF5F0A;
    box-shadow: 0 0 0 3px rgba(255, 95, 10, 0.12);
    background: #FFFFFF;
  }

  .login-box .input-group .input-group-text,
  .login-box .input-group .form-control {
    border: none !important;
    background: transparent !important;
    box-shadow: none !important;
    height: 44px;
    display: flex;
    align-items: center;
    padding: 0.375rem 0.85rem;
  }

  .login-box .input-group .input-group-text {
    color: #B0BAC5;
    font-size: 14px;
  }

  .login-box .input-group .form-control {
    font-size: 13.5px;
    color: #1A1A2E;
  }

  .login-box .input-group .form-control::placeholder {
    color: #C0C8D0;
    font-size: 12.5px;
  }

  .btn-password-toggle {
    border: none !important;
    background: transparent !important;
    box-shadow: none !important;
    padding: 0 12px !important;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 44px;
    color: #B0BAC5;
    cursor: pointer;
    transition: color 150ms;
  }

  .btn-password-toggle:hover {
    color: #FF5F0A;
  }

  /* Remember Me */
  .login-remember {
    accent-color: #FF5F0A;
    width: 15px;
    height: 15px;
    cursor: pointer;
    margin-top: 0;
  }

  .login-box .form-check-label {
    color: #6B7A80;
    font-size: 12.5px;
    cursor: pointer;
    user-select: none;
  }

  /* ===== LOGIN BUTTON ===== */
  .btn-login {
    width: 100%;
    height: 46px;
    background: linear-gradient(90deg, #FF6A00, #FF4500);
    border: none;
    color: #FFFFFF !important;
    font-weight: 700;
    font-size: 14.5px;
    border-radius: 12px;
    box-shadow: 0 6px 20px rgba(255, 95, 10, 0.28);
    transition: transform 180ms ease, box-shadow 180ms ease, opacity 180ms ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    letter-spacing: 0.3px;
  }

  .btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 26px rgba(255, 95, 10, 0.36);
    opacity: 0.96;
  }

  .btn-login:active {
    transform: translateY(1px);
    box-shadow: 0 4px 10px rgba(255, 95, 10, 0.25);
  }

  .btn-login * {
    color: #FFFFFF !important;
  }

  /* Spinner */
  .btn-spinner {
    width: 16px;
    height: 16px;
    border: 2.5px solid rgba(255, 255, 255, 0.3);
    border-top-color: #FFFFFF;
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

  /* ===== RESPONSIVE ===== */
  @media (max-width: 991px), (max-height: 640px) {
    html, body {
      overflow-y: auto !important;
      height: auto !important;
    }

    .login-page {
      height: auto;
      min-height: 100vh;
      overflow: visible;
      padding: 20px 16px;
    }

    .login-card-master {
      flex-direction: column;
      height: auto;
      max-height: none;
      min-height: auto;
      border-radius: 20px;
    }

    .login-left {
      width: 100%;
      height: auto;
      padding: 28px 20px 16px;
    }

    .login-illustration-img {
      max-height: 340px;
    }

    .login-right {
      width: 100%;
      padding: 28px 24px;
    }

    .login-box {
      max-width: 100%;
    }
  }

  @media (max-width: 480px) {
    .login-title {
      font-size: 22px;
    }

    .login-illustration-img {
      max-height: 260px;
    }
  }
</style>
