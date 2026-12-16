<style>
    .pk-form-bg {
        min-height: 100vh;
        position: relative;
        background-attachment: fixed !important;
        background-size: cover !important;
        background-position: center !important;
        padding: 2.25rem 0 3rem;
    }
    .pk-form-bg::before {
        content: '';
        position: fixed;
        inset: 0;
        background: linear-gradient(135deg, rgba(15, 23, 42, .52) 0%, rgba(37, 52, 73, .45) 100%);
        backdrop-filter: blur(2px);
        z-index: 0;
        pointer-events: none;
    }
    .pk-form-bg > .container {
        position: relative;
        z-index: 1;
        max-width: 1060px;
    }
    .pk-form-shell {
        border: 0 !important;
        border-radius: 18px !important;
        overflow: hidden;
        box-shadow: 0 24px 60px rgba(15, 23, 42, .32) !important;
        background: #ffffff;
    }
    .pk-form-banner {
        position: relative;
        overflow: hidden;
        padding: 1.65rem 2rem;
        background: linear-gradient(135deg, #253449 0%, #33445a 100%);
        color: #fff;
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 1rem;
    }
    .pk-form-banner::after {
        content: '';
        position: absolute;
        right: -50px;
        top: -50px;
        width: 220px;
        height: 220px;
        border-radius: 50%;
        background: radial-gradient(circle, rgba(205, 146, 68, .35) 0%, rgba(205, 146, 68, 0) 70%);
        pointer-events: none;
    }
    .pk-form-banner-left {
        display: flex;
        align-items: center;
        gap: 1rem;
        position: relative;
        z-index: 1;
    }
    .pk-form-logo-box {
        background: rgba(255, 255, 255, .95);
        padding: .45rem .75rem;
        border-radius: 12px;
        box-shadow: 0 4px 14px rgba(0, 0, 0, .18);
    }
    .pk-form-kicker {
        font-size: .7rem;
        font-weight: 800;
        letter-spacing: .14em;
        text-transform: uppercase;
        color: #f2c88e;
    }
    .pk-form-title {
        font-size: 1.45rem;
        font-weight: 800;
        margin: .15rem 0 .2rem;
        color: #fff;
        line-height: 1.2;
    }
    .pk-form-sub {
        font-size: .84rem;
        color: rgba(255, 255, 255, .82);
        margin: 0;
    }
    .pk-form-req-pill {
        position: relative;
        z-index: 1;
        background: rgba(255, 255, 255, .12);
        border: 1px solid rgba(255, 255, 255, .2);
        color: #fff;
        padding: .4rem .85rem;
        border-radius: 999px;
        font-size: .78rem;
        font-weight: 600;
    }
    .pk-form-shell .card-body {
        padding: 1.75rem 2rem 2rem;
    }
    .pk-form-shell .form-label,
    .pk-form-shell label {
        font-size: .82rem;
        font-weight: 700;
        color: #334155;
        margin-bottom: .35rem;
    }
    .pk-form-shell .form-control,
    .pk-form-shell .form-select {
        border-radius: 10px;
        border: 1px solid #cbd5e1;
        padding: .48rem .78rem;
        font-size: .88rem;
        transition: border-color .15s ease, box-shadow .15s ease;
    }
    .pk-form-shell .form-control:focus,
    .pk-form-shell .form-select:focus {
        border-color: #cd9244;
        box-shadow: 0 0 0 .2rem rgba(205, 146, 68, .18);
    }
    .pk-form-shell h5,
    .pk-form-shell h6,
    .pk-form-shell .text-warning {
        color: #253449 !important;
        font-weight: 800;
    }
    .pk-form-shell .bg-light {
        background-color: #f8fafc !important;
        border-left: 4px solid #cd9244 !important;
        border-radius: 8px;
        padding: .55rem .9rem !important;
    }
    .pk-btn-submit {
        background: linear-gradient(135deg, #cd9244 0%, #b9823b 100%);
        border: 0;
        color: #fff;
        font-weight: 800;
        font-size: 1rem;
        padding: .75rem 2.5rem;
        border-radius: 12px;
        box-shadow: 0 8px 20px rgba(205, 146, 68, .35);
        transition: transform .15s ease, box-shadow .15s ease;
    }
    .pk-btn-submit:hover {
        transform: translateY(-1px);
        box-shadow: 0 10px 24px rgba(205, 146, 68, .45);
        color: #fff;
    }
    @media (max-width: 767px) {
        .pk-form-banner { padding: 1.25rem; }
        .pk-form-shell .card-body { padding: 1.25rem; }
        .pk-form-title { font-size: 1.2rem; }
    }
</style>
