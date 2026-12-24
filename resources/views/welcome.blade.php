<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f6f8fc">
    <script>try{const theme=localStorage.getItem('kuk-theme');document.documentElement.dataset.theme=['light','dark','system'].includes(theme)?theme:'system'}catch{document.documentElement.dataset.theme='system'}</script>
    <title>{{ isset($user) ? 'Beranda' : 'Kuesioner LKPP' }} · KUK</title>
    <style>
        :root{--ink:#172b4d;--muted:#66758b;--line:#e4eaf2;--paper:#fff;--canvas:#f6f8fc;--brand:#155eef;--brand-dark:#1248b8;--brand-soft:#edf4ff;--green:#087443;--green-soft:#eaf8f0;--amber:#a15c07;--amber-soft:#fff6e5;--shadow:0 12px 32px rgba(25,48,85,.055);--radius:20px}
        *{box-sizing:border-box}html{scroll-behavior:smooth}body{margin:0;background:var(--canvas);color:var(--ink);font-family:Inter,ui-sans-serif,system-ui,-apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;font-size:14px;line-height:1.55;-webkit-font-smoothing:antialiased}a{color:inherit;text-decoration:none}button{font:inherit;cursor:pointer}svg{display:block;flex:none}.shell{width:min(1160px,100% - 32px);margin-inline:auto}.topbar{position:sticky;top:0;z-index:30;background:rgba(255,255,255,.94);border-bottom:1px solid rgba(222,230,240,.9);backdrop-filter:blur(16px)}.topbar-inner{min-height:76px;display:flex;align-items:center;justify-content:space-between;gap:24px}.desktop-brand{display:none}.brand{display:inline-flex;align-items:center;gap:11px;min-width:max-content}.brand-mark{width:42px;height:42px;border-radius:14px;display:grid;place-items:center;background:linear-gradient(145deg,#2168e9,#0d3c9e);color:white;box-shadow:0 6px 15px #155eef2b;font-weight:850;letter-spacing:-1.5px;font-size:13px}.brand-copy{display:flex;flex-direction:column;line-height:1.15}.brand-copy strong{font-size:15px;letter-spacing:.01em}.brand-copy span{margin-top:4px;font-size:11px;color:var(--muted)}.desktop-nav{display:flex;align-items:center;gap:3px;margin-left:auto;margin-right:auto;padding:5px;border:1px solid var(--line);border-radius:15px;background:var(--canvas)}.nav-link{position:relative;display:inline-flex;align-items:center;gap:9px;padding:10px 14px;border-radius:11px;color:var(--muted);font-weight:650;font-size:13px;transition:background .16s,color .16s,box-shadow .16s}.nav-link:hover{color:var(--ink);background:var(--paper)}.nav-link.active{background:var(--paper);color:var(--brand);box-shadow:0 1px 3px #172b4d12,0 0 0 1px var(--line)}.nav-link.active:after{content:"";position:absolute;left:50%;bottom:-6px;width:16px;height:2px;border-radius:2px;background:var(--brand);transform:translateX(-50%)}.header-actions{display:flex;align-items:center;gap:12px}.btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;min-height:42px;padding:0 16px;border:1px solid transparent;border-radius:12px;font-weight:700;font-size:13px;transition:transform .15s,background .15s,border-color .15s}.btn:active{transform:scale(.98)}.btn-primary{background:var(--brand);color:#fff;box-shadow:0 5px 12px #155eef20}.btn-primary:hover{background:var(--brand-dark)}.btn-secondary{background:#fff;border-color:var(--line);color:var(--ink)}.btn-secondary:hover{border-color:#b6c7e0;background:#fafdff}.profile{display:flex;align-items:center;gap:10px}.avatar{width:42px;height:42px;border-radius:50%;display:grid;place-items:center;overflow:hidden;background:#e6efff;color:#1749a7;font-size:14px;font-weight:800;flex:none;border:2px solid white;box-shadow:0 0 0 1px var(--line)}.avatar img{width:100%;height:100%;object-fit:cover}.profile-copy{display:flex;flex-direction:column;line-height:1.3}.profile-copy .greeting{font-size:11px;color:var(--muted)}.profile-copy strong{font-size:13px;margin-top:3px}.notification-wrap{position:relative}.icon-btn{width:42px;height:42px;display:grid;place-items:center;border:1px solid var(--line);background:#fff;color:#4b5f7c;border-radius:13px;position:relative}.icon-btn:hover{background:#f7faff}.notification-dot{position:absolute;right:9px;top:8px;width:7px;height:7px;border:2px solid white;background:#ef4444;border-radius:50%}.notification-panel{position:absolute;right:0;top:50px;width:min(320px,calc(100vw - 28px));padding:16px;background:#fff;border:1px solid var(--line);border-radius:16px;box-shadow:var(--shadow);display:none}.notification-panel.open{display:block}.notification-panel strong{font-size:14px}.notification-panel p{color:var(--muted);margin:8px 0 0;font-size:12px}.mobile-identity{display:none}.main{padding-top:28px;padding-bottom:56px}.eyebrow{display:inline-flex;align-items:center;gap:8px;color:var(--brand);font-size:11px;letter-spacing:.1em;text-transform:uppercase;font-weight:800}.eyebrow:before{content:"";width:20px;height:2px;background:currentColor;border-radius:5px}.page-heading{display:flex;justify-content:space-between;align-items:flex-end;gap:20px;margin-bottom:22px}.page-heading h1{margin:8px 0 4px;font-size:clamp(25px,3vw,34px);line-height:1.2;letter-spacing:-.04em}.page-heading p{margin:0;color:var(--muted);font-size:14px}.date-chip{display:inline-flex;align-items:center;gap:8px;padding:10px 13px;background:#fff;border:1px solid var(--line);border-radius:12px;color:#5c6d84;font-size:12px;font-weight:650;white-space:nowrap}.welcome-banner{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:24px;padding:27px 30px;border-radius:24px;background:linear-gradient(110deg,#103c91 0%,#155eef 70%,#387ef0 100%);color:#fff;box-shadow:0 15px 34px #155eef22;margin-bottom:22px}.welcome-banner:before,.welcome-banner:after{content:"";position:absolute;border:1px solid #ffffff22;border-radius:50%;pointer-events:none}.welcome-banner:before{width:260px;height:260px;right:110px;top:-190px}.welcome-banner:after{width:190px;height:190px;right:-42px;bottom:-135px}.banner-copy{position:relative;z-index:1;max-width:620px}.banner-copy .mini{font-size:12px;color:#d8e6ff;font-weight:650}.banner-copy h2{font-size:clamp(22px,3vw,30px);line-height:1.2;letter-spacing:-.035em;margin:7px 0 9px}.banner-copy p{max-width:530px;color:#e4edff;font-size:13px;margin:0}.banner-action{position:relative;z-index:1;display:flex;align-items:center;gap:10px;min-width:max-content;background:#fff;color:#1749a7;border-radius:13px;padding:12px 16px;font-weight:750;font-size:13px}.banner-action:hover{background:#f1f6ff}.stats-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px;margin-bottom:27px}.stat-card{display:flex;align-items:center;gap:14px;padding:18px;background:var(--paper);border:1px solid var(--line);border-radius:17px;box-shadow:0 3px 12px #19305504}.stat-icon{width:44px;height:44px;border-radius:14px;display:grid;place-items:center;background:var(--brand-soft);color:var(--brand)}.stat-icon.green{background:var(--green-soft);color:var(--green)}.stat-icon.amber{background:var(--amber-soft);color:var(--amber)}.stat-copy{display:flex;flex-direction:column}.stat-copy span{color:var(--muted);font-size:12px}.stat-copy strong{font-size:25px;letter-spacing:-.04em;line-height:1.25;margin-top:3px}.section-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:14px}.section-heading h2{margin:0;font-size:18px;letter-spacing:-.025em}.section-heading p{margin:3px 0 0;color:var(--muted);font-size:12px}.text-link{display:inline-flex;align-items:center;gap:6px;color:var(--brand);font-size:12px;font-weight:750}.survey-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}.survey-card{background:#fff;border:1px solid var(--line);border-radius:18px;padding:19px;display:flex;flex-direction:column;min-width:0;box-shadow:0 3px 12px #19305503;transition:border-color .18s,box-shadow .18s,transform .18s}.survey-card:hover{border-color:#c6d7f3;box-shadow:var(--shadow);transform:translateY(-2px)}.survey-card-top{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}.survey-symbol{width:42px;height:42px;border-radius:13px;display:grid;place-items:center;background:#edf4ff;color:#245ed0}.status-pill{display:inline-flex;align-items:center;gap:6px;border-radius:999px;padding:6px 9px;background:var(--green-soft);color:var(--green);font-size:10px;font-weight:800;white-space:nowrap}.status-pill:before{content:"";width:5px;height:5px;border-radius:50%;background:currentColor}.survey-card h3{font-size:16px;line-height:1.35;letter-spacing:-.02em;margin:15px 0 6px}.survey-description{color:var(--muted);font-size:12px;line-height:1.6;margin:0;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}.survey-meta{display:flex;flex-wrap:wrap;gap:9px 15px;margin-top:16px;padding-top:13px;border-top:1px solid #eef1f6;color:#697a91;font-size:11px}.meta-item{display:inline-flex;align-items:center;gap:6px}.survey-card-footer{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:18px}.deadline{font-size:11px;color:#687a91}.deadline strong{display:block;color:#334763;font-size:12px;margin-top:2px}.btn-card{min-height:38px;padding-inline:13px;font-size:12px}.empty-state{padding:38px 20px;text-align:center;background:#fff;border:1px dashed #d4deec;border-radius:18px}.empty-icon{margin:0 auto 12px;width:48px;height:48px;border-radius:16px;background:var(--brand-soft);color:var(--brand);display:grid;place-items:center}.empty-state h3{margin:0 0 5px;font-size:15px}.empty-state p{margin:0 auto 14px;max-width:390px;color:var(--muted);font-size:12px}.content-card{background:#fff;border:1px solid var(--line);border-radius:18px;overflow:hidden}.table-wrap{overflow-x:auto}.history-table{width:100%;border-collapse:collapse;min-width:640px}.history-table th,.history-table td{padding:15px 18px;text-align:left;border-bottom:1px solid #eef1f6;font-size:12px}.history-table th{background:#f9fbfe;color:#75849a;font-size:10px;text-transform:uppercase;letter-spacing:.08em;font-weight:800}.history-table td{color:#3e516d}.history-table td strong{display:block;color:var(--ink);font-size:12px}.history-table tr:last-child td{border-bottom:0}.history-mobile{display:none}.help-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}.help-card{background:#fff;border:1px solid var(--line);border-radius:17px;padding:20px}.help-card h3{margin:12px 0 7px;font-size:15px}.help-card p{margin:0;color:var(--muted);font-size:12px}.help-card .stat-icon{width:40px;height:40px}.faq-list{margin-top:18px;display:grid;gap:10px}.faq-list details{background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px}.faq-list summary{font-size:13px;font-weight:750;cursor:pointer}.faq-list details p{font-size:12px;color:var(--muted);margin:9px 0 0}.footer{display:flex;justify-content:space-between;gap:16px;padding:22px 0 8px;color:#8794a8;font-size:11px}.mobile-bottom{display:none}.guest-main{padding-top:42px;padding-bottom:64px}.guest-hero{position:relative;overflow:hidden;display:grid;grid-template-columns:1.1fr .9fr;gap:36px;align-items:center;padding:clamp(26px,5vw,58px);background:#fff;border:1px solid var(--line);border-radius:28px;box-shadow:var(--shadow)}.guest-hero h1{font-size:clamp(34px,5vw,56px);line-height:1.08;letter-spacing:-.055em;margin:14px 0 18px;max-width:650px}.guest-hero h1 span{color:var(--brand)}.guest-hero .lead{max-width:570px;color:var(--muted);font-size:15px;line-height:1.8;margin:0}.guest-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:25px}.guest-note{display:flex;align-items:center;gap:9px;color:#64748b;font-size:12px;margin-top:18px}.guest-visual{position:relative;min-height:300px;display:grid;place-items:center}.visual-orbit{position:absolute;width:280px;height:280px;border-radius:50%;background:linear-gradient(140deg,#eff5ff,#e5edff);border:1px solid #d7e5ff}.visual-orbit:before,.visual-orbit:after{content:"";position:absolute;border:1px solid #b7d0ff;border-radius:50%;inset:24px}.visual-orbit:after{inset:50px}.visual-card{position:relative;z-index:1;width:min(300px,100%);padding:19px;background:#fff;border:1px solid var(--line);border-radius:20px;box-shadow:0 20px 48px #1d3b6a1a;transform:rotate(-3deg)}.visual-card-head{display:flex;align-items:center;gap:10px;padding-bottom:14px;border-bottom:1px solid #eef1f6}.visual-card-head .small-logo{width:34px;height:34px;border-radius:11px;background:var(--brand);color:#fff;display:grid;place-items:center;font-size:10px;font-weight:900}.visual-card-head strong{display:block;font-size:12px}.visual-card-head span{display:block;font-size:10px;color:var(--muted)}.fake-line{height:8px;border-radius:9px;background:#eaf0f8;margin-top:14px}.fake-line.short{width:62%}.fake-option{display:flex;align-items:center;gap:9px;margin-top:14px;color:#53647b;font-size:10px}.fake-check{width:15px;height:15px;border:1.5px solid #9bb0ce;border-radius:5px}.fake-check.checked{background:var(--brand);border-color:var(--brand);box-shadow:inset 0 0 0 3px #fff}.visual-badge{position:absolute;z-index:2;display:flex;align-items:center;gap:8px;background:#fff;border:1px solid var(--line);box-shadow:var(--shadow);padding:10px 13px;border-radius:14px;font-size:11px;font-weight:750}.visual-badge.one{top:20px;right:0}.visual-badge.two{bottom:24px;left:0}.badge-dot{width:9px;height:9px;border-radius:50%;background:#12b76a}.features{display:grid;grid-template-columns:repeat(3,1fr);gap:14px;margin-top:18px}.feature{display:flex;gap:14px;padding:20px;background:#fff;border:1px solid var(--line);border-radius:17px}.feature .stat-icon{width:42px;height:42px}.feature h3{font-size:14px;margin:1px 0 5px}.feature p{font-size:12px;color:var(--muted);margin:0}.guest-footer{display:flex;align-items:center;justify-content:space-between;gap:20px;padding-top:25px;color:#7d8ba1;font-size:11px}
        @media(min-width:900px){.mobile-only{display:none!important}.desktop-brand{display:inline-flex!important}}
        @media(max-width:899px){.shell{width:min(100% - 28px,680px)}.topbar-inner{min-height:72px;gap:12px}.desktop-nav{display:none}.desktop-profile{display:none}.mobile-identity{display:flex;align-items:center;gap:10px;min-width:0}.mobile-identity .avatar{width:42px;height:42px}.profile-copy{min-width:0}.profile-copy strong{max-width:190px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.topbar-inner.logged-in{min-height:78px}.brand-mark{width:39px;height:39px}.brand-copy strong{font-size:14px}.header-actions{margin-left:auto}.main{padding-top:23px;padding-bottom:105px}.page-heading{align-items:flex-start}.page-heading h1{font-size:26px}.date-chip{display:none}.welcome-banner{padding:22px;align-items:flex-start;flex-direction:column;gap:18px;border-radius:20px}.banner-action{min-height:42px}.stats-grid{gap:9px}.stat-card{padding:13px 11px;gap:10px;align-items:flex-start;flex-direction:column}.stat-icon{width:38px;height:38px;border-radius:12px}.stat-copy strong{font-size:23px}.stat-copy span{font-size:11px}.survey-grid{grid-template-columns:1fr}.survey-card{padding:17px}.section-heading h2{font-size:17px}.help-grid{grid-template-columns:1fr}.footer{padding-bottom:20px}.mobile-bottom{position:fixed;z-index:40;bottom:max(12px,env(safe-area-inset-bottom));left:50%;width:min(440px,calc(100% - 28px));display:grid;grid-template-columns:repeat(4,1fr);gap:4px;padding:6px;background:rgba(255,255,255,.96);border:1px solid #e4eaf2;border-radius:20px;box-shadow:0 8px 28px rgba(23,43,77,.14);backdrop-filter:blur(18px);transform:translateX(-50%)}.bottom-link{position:relative;isolation:isolate;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:4px;min-height:54px;border-radius:15px;color:#7b8aa0;font-size:10px;font-weight:700;transition:color .22s ease}.bottom-link-indicator{position:absolute;z-index:-1;inset:0;border-radius:15px;background:var(--brand-soft);opacity:0;transform:scale(.82);transition:transform .24s cubic-bezier(.2,.8,.2,1),opacity .18s ease}.bottom-link.active{color:var(--brand)}.bottom-link.active .bottom-link-indicator{opacity:1;transform:scale(1)}.bottom-link svg{width:20px;height:20px;transition:transform .24s cubic-bezier(.2,.8,.2,1)}.bottom-link.active svg{transform:translateY(-1px) scale(1.06)}.bottom-link span{line-height:1}.bottom-link:focus-visible{outline:2px solid var(--brand);outline-offset:2px}@media(prefers-reduced-motion:reduce){.bottom-link,.bottom-link-indicator,.bottom-link svg{transition:none!important}.bottom-link.active svg{transform:none}}.guest-main{padding-top:24px;padding-bottom:28px}.guest-hero{grid-template-columns:1fr;gap:18px;padding:28px 23px;border-radius:22px}.guest-hero h1{font-size:clamp(34px,9vw,47px)}.guest-hero .lead{font-size:14px}.guest-visual{min-height:265px;margin-top:3px}.visual-orbit{width:235px;height:235px}.visual-badge.one{right:0;top:5px}.visual-badge.two{left:0;bottom:5px}.features{grid-template-columns:1fr;gap:10px}.feature{padding:16px}.guest-footer{align-items:flex-start;flex-direction:column;gap:5px}.history-table{min-width:600px}}
        @media(max-width:390px){.shell{width:calc(100% - 22px)}.brand-copy span{font-size:10px}.mobile-identity{gap:8px}.mobile-identity .avatar{width:38px;height:38px}.profile-copy .greeting{font-size:10px}.profile-copy strong{font-size:12px;max-width:150px}.icon-btn{width:39px;height:39px}.stats-grid{grid-template-columns:repeat(3,minmax(0,1fr))}.stat-card{padding:11px 9px}.stat-copy strong{font-size:21px}.stat-copy span{font-size:10px}.survey-card-footer{align-items:flex-end}.deadline{max-width:135px}.guest-actions .btn{flex:1}.visual-badge{padding:8px 10px;font-size:10px}}
        @media(prefers-reduced-motion:reduce){*,*:before,*:after{scroll-behavior:auto!important;transition:none!important}}

        .profile-trigger{border:0;background:transparent;color:inherit;padding:0;cursor:pointer;text-align:left}.profile-trigger:focus-visible,.theme-option:focus-visible,.profile-menu-item:focus-visible{outline:3px solid #8bb5ff;outline-offset:3px}.profile-menu-wrap{position:relative}.desktop-profile-trigger{display:flex;align-items:center;gap:6px}.desktop-profile-trigger .avatar{width:40px;height:40px}.profile-chevron{color:var(--muted)}.profile-panel{position:fixed;z-index:60;right:max(16px,calc((100vw - 1160px)/2));top:66px;width:min(320px,calc(100vw - 24px));padding:10px;background:var(--paper);border:1px solid var(--line);border-radius:18px;box-shadow:0 20px 60px rgba(25,48,85,.18);color:var(--ink)}.profile-panel[hidden],.modal-backdrop[hidden]{display:none!important}.profile-panel:not([hidden]){transform-origin:top right;animation:popover-in .2s cubic-bezier(.2,.8,.2,1) both}.notification-panel.open{transform-origin:top right;animation:popover-in .2s cubic-bezier(.2,.8,.2,1) both}@keyframes popover-in{from{opacity:0;transform:translateY(-7px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}.profile-panel:not([hidden]){transform-origin:top right;animation:popover-in .2s cubic-bezier(.2,.8,.2,1) both}.notification-panel.open{transform-origin:top right;animation:popover-in .2s cubic-bezier(.2,.8,.2,1) both}.profile-panel.is-closing,.notification-panel.is-closing{animation:popover-out .14s ease-in both;pointer-events:none}@keyframes popover-in{from{opacity:0;transform:translateY(-7px) scale(.97)}to{opacity:1;transform:translateY(0) scale(1)}}@keyframes popover-out{to{opacity:0;transform:translateY(-5px) scale(.98)}}.profile-panel-head{display:flex;align-items:center;gap:11px;padding:9px 8px 14px}.profile-panel-head>div{display:flex;flex-direction:column;min-width:0}.profile-panel-head strong{font-size:13px;overflow:hidden;text-overflow:ellipsis}.profile-panel-head span:not(.avatar){font-size:11px;color:var(--muted);overflow:hidden;text-overflow:ellipsis}.profile-panel-section{border-top:1px solid var(--line);padding:12px 7px}.menu-caption{display:block;font-size:10px;text-transform:uppercase;letter-spacing:.08em;color:var(--muted);font-weight:800;margin:0 0 9px}.theme-options{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:5px}.theme-option{border:1px solid var(--line);border-radius:10px;background:transparent;color:var(--muted);padding:9px 4px;font-size:11px;font-weight:700;display:flex;flex-direction:column;align-items:center;gap:4px}.theme-option span{font-size:16px}.theme-option.selected{background:var(--brand-soft);color:var(--brand);border-color:#b7ceff}.profile-menu-item{display:flex;align-items:center;gap:10px;width:100%;border:0;border-radius:10px;background:transparent;color:var(--ink);padding:11px 9px;font-size:12px;font-weight:700;text-align:left}.profile-menu-item:hover{background:var(--brand-soft);color:var(--brand)}.profile-panel-divider{height:1px;background:var(--line);margin:5px 0}.logout-item{color:#b42318}.modal-backdrop{position:fixed;inset:0;z-index:80;background:rgba(15,23,42,.46);display:grid;place-items:center;padding:18px}.profile-modal{width:min(460px,100%);background:var(--paper);color:var(--ink);border:1px solid var(--line);border-radius:22px;padding:24px;box-shadow:0 24px 80px rgba(15,23,42,.25)}.modal-head{display:flex;justify-content:space-between;gap:15px;align-items:flex-start;margin-bottom:22px}.modal-head h2{font-size:24px;letter-spacing:-.04em;margin:6px 0 0}.modal-close{border:0;background:var(--canvas);color:var(--muted);width:34px;height:34px;border-radius:10px;font-size:23px}.profile-form{display:grid;gap:15px}.profile-form label{display:grid;gap:7px;font-size:12px;font-weight:750}.profile-form label span{font-weight:500;color:var(--muted)}.profile-form input{width:100%;height:44px;border:1px solid var(--line);border-radius:11px;background:var(--canvas);color:var(--ink);padding:0 12px;font:inherit}.profile-form input:focus{outline:2px solid #8bb5ff;border-color:#8bb5ff}.modal-actions{display:flex;justify-content:flex-end;gap:9px;margin-top:7px}.purpose-section,.role-section{margin-top:54px}.purpose-heading{max-width:760px;margin-bottom:22px}.purpose-heading h2{font-size:clamp(25px,4vw,36px);line-height:1.17;letter-spacing:-.045em;margin:12px 0}.purpose-heading p{max-width:720px;color:var(--muted);font-size:14px;line-height:1.8;margin:0}.purpose-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.purpose-card,.role-grid article{background:var(--paper);border:1px solid var(--line);border-radius:18px;padding:22px}.purpose-number{display:grid;place-items:center;width:38px;height:38px;border-radius:12px;background:var(--brand-soft);color:var(--brand);font-weight:850;font-size:12px}.purpose-card h3,.role-grid h3{font-size:15px;letter-spacing:-.02em;margin:16px 0 7px}.purpose-card p,.role-grid p{color:var(--muted);font-size:12px;line-height:1.75;margin:0}.role-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}.role-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:13px;background:var(--brand-soft);color:var(--brand);font-size:23px}.role-grid h3{margin-top:13px}.privacy-callout{display:flex;align-items:center;gap:17px;margin-top:28px;padding:22px;background:var(--brand-soft);border:1px solid #d6e4ff;border-radius:18px}.privacy-icon{width:42px;height:42px;display:grid;place-items:center;border-radius:50%;background:var(--paper);color:var(--brand);font-size:22px;font-weight:800;flex:none}.privacy-callout>div{flex:1}.privacy-callout h2{font-size:16px;margin:0 0 5px}.privacy-callout p{font-size:12px;line-height:1.7;color:var(--muted);margin:0}.privacy-callout .btn{flex:none}
        :root[data-theme="dark"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--green:#68d5a0;--green-soft:#15382e;--amber:#f2c16d;--amber-soft:#3a2c16;--shadow:0 12px 32px rgba(0,0,0,.25)}
        :root[data-theme="dark"] body{background:var(--canvas);color:var(--ink)}:root[data-theme="dark"] .topbar,:root[data-theme="dark"] .mobile-bottom{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="dark"] .btn-secondary,:root[data-theme="dark"] .icon-btn,:root[data-theme="dark"] .date-chip,:root[data-theme="dark"] .survey-card,:root[data-theme="dark"] .empty-state,:root[data-theme="dark"] .content-card,:root[data-theme="dark"] .help-card,:root[data-theme="dark"] .faq-list details,:root[data-theme="dark"] .guest-hero,:root[data-theme="dark"] .feature,:root[data-theme="dark"] .visual-card,:root[data-theme="dark"] .visual-badge,:root[data-theme="dark"] .purpose-card,:root[data-theme="dark"] .role-grid article{background:var(--paper);color:var(--ink);border-color:var(--line)}:root[data-theme="dark"] .history-table th{background:#111a29}:root[data-theme="dark"] .history-table th,:root[data-theme="dark"] .history-table td,:root[data-theme="dark"] .survey-meta{border-color:var(--line)}:root[data-theme="dark"] .history-table td,:root[data-theme="dark"] .deadline strong{color:var(--ink)}:root[data-theme="dark"] .visual-orbit{background:linear-gradient(140deg,#1b2a41,#192743);border-color:#2c4266}:root[data-theme="dark"] .fake-line{background:#28364a}:root[data-theme="dark"] .profile-form input{background:#101827}:root[data-theme="dark"] .privacy-callout{background:#162943;border-color:#2a4164}:root[data-theme="dark"] .privacy-icon{background:#1f3555}
        @media(prefers-color-scheme:dark){:root[data-theme="system"]{color-scheme:dark;--ink:#e6edf7;--muted:#a0aec2;--line:#2a374b;--paper:#151e2d;--canvas:#0c1422;--brand:#80aaff;--brand-dark:#a1beff;--brand-soft:#1b2d4a;--green:#68d5a0;--green-soft:#15382e;--amber:#f2c16d;--amber-soft:#3a2c16;--shadow:0 12px 32px rgba(0,0,0,.25)}:root[data-theme="system"] body{background:var(--canvas);color:var(--ink)}:root[data-theme="system"] .topbar,:root[data-theme="system"] .mobile-bottom{background:rgba(16,25,39,.96);border-color:var(--line)}:root[data-theme="system"] .btn-secondary,:root[data-theme="system"] .icon-btn,:root[data-theme="system"] .date-chip,:root[data-theme="system"] .survey-card,:root[data-theme="system"] .empty-state,:root[data-theme="system"] .content-card,:root[data-theme="system"] .help-card,:root[data-theme="system"] .faq-list details,:root[data-theme="system"] .guest-hero,:root[data-theme="system"] .feature,:root[data-theme="system"] .visual-card,:root[data-theme="system"] .visual-badge,:root[data-theme="system"] .purpose-card,:root[data-theme="system"] .role-grid article{background:var(--paper);color:var(--ink);border-color:var(--line)}:root[data-theme="system"] .history-table th{background:#111a29}:root[data-theme="system"] .history-table th,:root[data-theme="system"] .history-table td,:root[data-theme="system"] .survey-meta{border-color:var(--line)}:root[data-theme="system"] .history-table td,:root[data-theme="system"] .deadline strong{color:var(--ink)}:root[data-theme="system"] .visual-orbit{background:linear-gradient(140deg,#1b2a41,#192743);border-color:#2c4266}:root[data-theme="system"] .fake-line{background:#28364a}:root[data-theme="system"] .profile-form input{background:#101827}:root[data-theme="system"] .privacy-callout{background:#162943;border-color:#2a4164}:root[data-theme="system"] .privacy-icon{background:#1f3555}}
        @media(max-width:899px){.profile-panel{right:12px;top:66px}.purpose-section,.role-section{margin-top:38px}.purpose-grid,.role-grid{grid-template-columns:1fr}.purpose-card,.role-grid article{padding:18px}.privacy-callout{align-items:flex-start;flex-wrap:wrap;padding:18px}.privacy-callout>div{min-width:calc(100% - 60px)}.privacy-callout .btn{margin-left:59px}.desktop-profile-trigger .avatar{width:38px;height:38px}}
        @media(min-width:900px){.mobile-identity{display:none!important}.desktop-profile{display:block!important}.desktop-profile-trigger .profile-chevron{display:none}.profile-panel{position:fixed;top:66px}}

        .portal-flash{padding:13px 16px;border:1px solid #9ed8b5;background:var(--green-soft);color:var(--green);border-radius:12px;margin:0 0 18px;font-size:13px;font-weight:700}.profile-errors{border:1px solid #f1b4b4;background:#fff1f1;color:#a11b1b;border-radius:10px;padding:10px 12px;font-size:12px}.profile-menu-wrap{margin-left:2px}
        :root[data-theme="dark"] .notification-panel{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="dark"] .icon-btn{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="dark"] .avatar{border-color:var(--paper)}:root[data-theme="dark"] .stat-card{background:var(--paper);border-color:var(--line)}:root[data-theme="dark"] .profile-errors{background:#3b1f27;color:#ffc6cb;border-color:#71323d}
        @media(prefers-color-scheme:dark){:root[data-theme="system"] .notification-panel{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="system"] .icon-btn{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="system"] .avatar{border-color:var(--paper)}:root[data-theme="system"] .stat-card{background:var(--paper);border-color:var(--line)}:root[data-theme="system"] .profile-errors{background:#3b1f27;color:#ffc6cb;border-color:#71323d}}
    
/* V31 — Maze-inspired landing page: editorial typography, generous whitespace, interactive role preview. */
.landing-page{overflow:hidden;background:var(--canvas)}
:root{--landing-shell-width:min(1180px,calc(100% - 44px))}.landing-shell{width:var(--landing-shell-width);margin-inline:auto}
.landing-hero{position:relative;min-height:650px;padding-top:74px;padding-bottom:70px;display:grid;grid-template-columns:minmax(0,1fr) minmax(420px,.95fr);align-items:center;gap:36px}
.hero-copy{position:relative;z-index:3;padding-bottom:18px}.landing-kicker,.landing-eyebrow{display:inline-flex;align-items:center;gap:9px;font-size:11px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--brand)}.kicker-spark{display:grid;place-items:center;width:24px;height:24px;border-radius:8px;background:#e8f4ff;color:#155eef;font-size:15px}
.hero-copy h1{max-width:670px;font-size:clamp(42px,5.5vw,72px);line-height:1.02;letter-spacing:-.065em;margin:24px 0 22px;font-weight:780}.hero-copy h1 span,.story-heading h2 em,.roles-intro h2 em,.privacy-copy h2 em,.cta-copy h2 em{font-style:normal;color:#155eef}.hero-lead{max-width:530px;font-size:16px;line-height:1.8;color:var(--muted);margin:0}.hero-actions{display:flex;flex-wrap:wrap;gap:11px;margin-top:30px}.landing-btn{min-height:49px;padding:0 19px;display:inline-flex;align-items:center;justify-content:center;gap:18px;border-radius:14px;font-size:13px;font-weight:750;transition:transform .2s,box-shadow .2s,background .2s;border:1px solid transparent}.landing-btn:hover{transform:translateY(-2px)}.landing-btn-primary{background:#155eef;color:white;box-shadow:0 10px 24px #155eef2b}.landing-btn-primary:hover{background:#104cc8;box-shadow:0 13px 28px #155eef3d}.landing-btn-light{background:var(--paper);border-color:var(--line);color:var(--ink)}.landing-btn-light:hover{border-color:#b7cbef;box-shadow:var(--shadow)}.hero-trust{display:flex;align-items:center;gap:12px;margin-top:27px;color:var(--muted);font-size:11px;line-height:1.55}.hero-trust strong{color:var(--ink);font-size:12px}.trust-avatars{display:flex;align-items:center;padding-left:2px}.trust-avatars i{display:grid;place-items:center;width:29px;height:29px;border-radius:50%;border:2px solid var(--canvas);margin-left:-3px;background:#e4edff;color:#155eef;font-style:normal;font-weight:900}.trust-avatars i:nth-child(2){background:#ddf8ec;color:#087443}.trust-avatars i:nth-child(3){background:#f5e8ff;color:#8444bd}
.hero-product{position:relative;min-width:0;min-height:480px;display:grid;place-items:center}.product-glow{position:absolute;width:430px;height:430px;border-radius:50%;background:radial-gradient(circle,#e6efff 0%,#edf3ff 45%,transparent 72%);filter:blur(3px)}.hero-orbit{position:absolute;border:1px solid #cddcff;border-radius:50%;pointer-events:none}.orbit-one{width:440px;height:440px}.orbit-two{width:510px;height:510px;border-style:dashed;opacity:.7}.mock-window{position:relative;z-index:2;width:min(100%,470px);background:var(--paper);border:1px solid #dfe7f4;border-radius:22px;box-shadow:0 28px 80px #183b741e;overflow:hidden;transform:rotate(1.2deg);transition:transform .35s}.mock-window:hover{transform:rotate(0) translateY(-3px)}.mock-window-bar{height:44px;display:flex;align-items:center;gap:12px;padding:0 15px;border-bottom:1px solid var(--line);color:#7a8aa2;font-size:10px}.window-dots{display:flex;gap:4px}.window-dots i{width:7px;height:7px;border-radius:50%;background:#d6dfeb}.window-dots i:first-child{background:#f1a5a0}.window-dots i:nth-child(2){background:#f1cf7b}.window-dots i:nth-child(3){background:#9ddbb9}.mock-window-bar>span:nth-child(2){flex:1}.mock-window-bar b{color:#c2cede}.mock-lock{padding:5px 7px;background:#f0faf5;color:#148356;border-radius:6px;font-weight:800}.mock-content{padding:24px 26px 20px}.mock-kicker{display:flex;align-items:center;gap:10px;color:#52647d;font-size:9px;font-weight:850;letter-spacing:.07em}.mock-kicker small{display:block;color:#9aa7b8;font-size:8px;letter-spacing:.09em;margin-top:4px}.mock-brand-mark{width:35px;height:35px;border-radius:11px;background:linear-gradient(140deg,#2268ed,#1046b5);display:grid;place-items:center;color:white;font-size:14px;font-weight:900;letter-spacing:-.05em}.mock-step{margin-left:auto;padding:6px 8px;background:#f3f6fb;border-radius:7px;color:#8796ab;font-size:9px}.mock-progress{height:4px;background:#edf1f7;border-radius:99px;margin-top:20px;overflow:hidden}.mock-progress span{display:block;width:42%;height:100%;border-radius:99px;background:#155eef;transition:width .3s}.mock-content h3{font-size:20px;line-height:1.35;letter-spacing:-.035em;margin:22px 0 7px;color:var(--ink)}.mock-content>p{font-size:11px;color:var(--muted);margin:0 0 18px}.mock-answers{display:grid;gap:8px}.mock-answer{display:flex;align-items:center;gap:10px;width:100%;text-align:left;padding:12px 13px;background:var(--paper);border:1px solid var(--line);border-radius:11px;color:var(--ink);font-size:11px;transition:border-color .15s,background .15s}.mock-answer:hover{border-color:#8db1ff}.answer-radio{width:15px;height:15px;border:1.5px solid #aab8cb;border-radius:50%;flex:none}.mock-answer.selected{border-color:#8eb3ff;background:#f2f7ff;color:#1749a7}.mock-answer.selected .answer-radio{border:4px solid #155eef}.answer-check{display:none;margin-left:auto;color:#155eef;font-weight:900}.mock-answer.selected .answer-check{display:inline}.mock-submit-row{display:flex;align-items:center;justify-content:space-between;gap:12px;margin-top:20px;padding-top:15px;border-top:1px solid var(--line);font-size:9px;color:#8492a7}.mock-secure-dot{display:inline-block;width:6px;height:6px;border-radius:50%;background:#19a66a;margin-right:5px}.mock-submit-row button{border:0;background:#155eef;color:#fff;border-radius:9px;padding:9px 12px;font-size:10px;font-weight:750}.mock-submit-row button span{margin-left:10px}.float-chip{position:absolute;z-index:4;display:flex;align-items:center;gap:9px;padding:11px 14px;background:var(--paper);border:1px solid var(--line);border-radius:14px;box-shadow:0 12px 30px #17355d12;animation:chipFloat 5s ease-in-out infinite}.float-chip strong{display:block;font-size:10px;color:var(--ink)}.float-chip small{display:block;font-size:9px;color:var(--muted);margin-top:3px}.chip-icon{display:grid;place-items:center;width:30px;height:30px;border-radius:10px;font-weight:900}.chip-icon.mint{background:#e1f8ed;color:#118456}.chip-icon.violet{background:#f0e8ff;color:#8252c5}.chip-top{top:36px;right:-10px}.chip-bottom{bottom:32px;left:-15px;animation-delay:-2.2s}.hero-scroll-hint{position:absolute;bottom:18px;left:0;display:flex;align-items:center;gap:10px;color:#91a0b4;font-size:10px}.hero-scroll-hint span{height:28px;width:18px;border:1.5px solid #b5c2d4;border-radius:12px;position:relative}.hero-scroll-hint span:after{content:"";position:absolute;top:5px;left:7px;width:2px;height:5px;background:#155eef;border-radius:3px;animation:scrollDot 1.6s infinite}
.landing-hero{isolation:isolate}.landing-hero:before{content:"";position:absolute;z-index:-1;inset:28px -28px 48px 43%;border:1px solid #dce7fb;border-radius:38px;background:linear-gradient(135deg,#f8fbff 0%,#eef4ff 58%,#f8faff 100%);pointer-events:none}.hero-product{transform:translate3d(0,var(--hero-scroll-shift,0px),0);transition:transform .2s linear}.product-glow{animation:heroGlowBreath 6s ease-in-out infinite}.orbit-one{animation:heroOrbitTurn 44s linear infinite}.orbit-two{animation:heroOrbitTurn 70s linear infinite reverse}.mock-window{transform-origin:center;animation:heroWindowDrift 7s ease-in-out infinite}.mock-window:hover{animation-play-state:paused;transform:rotate(0) translateY(-3px)}.hero-product.is-scrolled .mock-window{animation-play-state:paused;transform:rotate(0) scale(.97)}.mock-content{position:relative;z-index:1;transition:opacity .32s ease,transform .42s cubic-bezier(.2,.75,.25,1)}.hero-product.is-scrolled .mock-content{opacity:0;transform:translateY(-14px);pointer-events:none}.mock-scroll-summary{position:absolute;z-index:2;inset:44px 0 0;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;padding:24px;text-align:center;background:var(--paper);opacity:0;transform:translateY(18px) scale(.98);pointer-events:none;transition:opacity .35s ease,transform .5s cubic-bezier(.2,.75,.25,1)}.hero-product.is-scrolled .mock-scroll-summary{opacity:1;transform:translateY(0) scale(1)}.summary-success-mark{display:grid;place-items:center;width:58px;height:58px;border:1px solid #bbf0d2;border-radius:20px;background:linear-gradient(145deg,#ecfff4,#dff9eb);color:#118456;box-shadow:0 10px 25px #18a56c18}.summary-success-mark svg{width:29px;height:29px}.summary-eyebrow{color:#158354;font-size:9px;font-weight:850;letter-spacing:.13em}.mock-scroll-summary h3{max-width:300px;margin:0;color:var(--ink);font-size:clamp(19px,2vw,25px);line-height:1.2;letter-spacing:-.045em}.mock-scroll-summary p{max-width:310px;margin:0;color:var(--muted);font-size:11px}.summary-progress{width:min(100%,270px);height:5px;margin-top:5px;overflow:hidden;border-radius:99px;background:#e9f1ec}.summary-progress span{display:block;width:100%;height:100%;border-radius:inherit;background:linear-gradient(90deg,#20a56d,#72d6a0);transform-origin:left;animation:summaryProgressIn .8s cubic-bezier(.2,.75,.25,1) both}.summary-metrics{display:flex;justify-content:center;gap:30px;margin-top:3px}.summary-metrics span{display:grid;gap:2px}.summary-metrics strong{color:var(--ink);font-size:15px;letter-spacing:-.03em}.summary-metrics small{color:var(--muted);font-size:9px}.summary-bars{display:flex;align-items:flex-end;gap:6px;height:39px;margin-top:4px}.summary-bars i{display:block;width:9px;height:var(--bar-height);border-radius:5px 5px 2px 2px;background:linear-gradient(180deg,#7eabff,#3f75e8);transform-origin:bottom;animation:summaryBarIn .65s cubic-bezier(.2,.75,.25,1) both;animation-delay:var(--bar-delay)}.hero-product.is-scrolled .chip-top{transform:translate(-8px,5px)}.hero-product.is-scrolled .chip-bottom{transform:translate(8px,-5px)}.hero-scroll-hint{transition:opacity .25s,transform .3s}.landing-hero.is-scrolled .hero-scroll-hint{opacity:0;transform:translateY(8px)}
@keyframes heroWindowDrift{0%,100%{transform:translateY(0) rotate(1.2deg)}50%{transform:translateY(-9px) rotate(.35deg)}}@keyframes heroGlowBreath{0%,100%{opacity:.72;transform:scale(.96)}50%{opacity:1;transform:scale(1.04)}}@keyframes heroOrbitTurn{to{transform:rotate(360deg)}}@keyframes summaryProgressIn{from{transform:scaleX(.08)}to{transform:scaleX(1)}}@keyframes summaryBarIn{from{transform:scaleY(.12);opacity:.35}to{transform:scaleY(1);opacity:1}}
@media(max-width:980px){.landing-hero:before{inset:34% 0 8% 7%;border-radius:30px}}
@media(max-width:700px){.landing-hero:before{inset:38% 0 8% 3%;border-radius:24px}.mock-scroll-summary{gap:7px;padding:14px}.summary-success-mark{width:48px;height:48px;border-radius:16px}.summary-success-mark svg{width:24px;height:24px}.mock-scroll-summary h3{font-size:18px}.mock-scroll-summary p{font-size:10px}.summary-progress{width:min(100%,220px)}.summary-metrics{gap:22px}.summary-metrics strong{font-size:13px}.summary-bars{height:32px;gap:5px}.summary-bars i{width:7px}}
:root[data-theme="dark"] .landing-hero:before{background:linear-gradient(135deg,#111e32 0%,#152744 58%,#111d30 100%);border-color:#2a4267}
@media(prefers-color-scheme:dark){:root[data-theme="system"] .landing-hero:before{background:linear-gradient(135deg,#111e32 0%,#152744 58%,#111d30 100%);border-color:#2a4267}}
.summary-progress span,.summary-bars i{animation:none}
.hero-product.is-submitted .summary-progress span{animation:summaryProgressIn .8s cubic-bezier(.2,.75,.25,1) both}
.hero-product.is-submitted .summary-bars i{animation:summaryBarIn .65s cubic-bezier(.2,.75,.25,1) both;animation-delay:var(--bar-delay)}
@media(prefers-reduced-motion:reduce){.hero-product .product-glow,.hero-product .hero-orbit,.hero-product .float-chip,.hero-product .mock-window,.hero-product.is-submitted .summary-progress span,.hero-product.is-submitted .summary-bars i{animation:none!important}}
@media(max-width:420px){.brand{min-width:0}.brand-copy{min-width:0}.brand-copy span{display:none}.brand-copy strong{overflow:hidden;text-overflow:ellipsis;white-space:nowrap}.header-actions{flex-shrink:0;gap:8px}.header-actions .btn{padding-inline:12px;font-size:12px}}
@media(max-width:360px){.header-actions{gap:6px}.header-actions .btn{padding-inline:10px;font-size:11px}.brand-mark{width:34px;height:34px}.brand-copy strong{font-size:12px}}
.landing-proof{padding:24px 0 52px;border-top:1px solid var(--line)}.landing-proof>p{font-size:9px;font-weight:850;letter-spacing:.14em;color:#94a2b5;text-align:center;margin:0 0 22px}.proof-items{display:grid;grid-template-columns:repeat(4,1fr);gap:14px}.proof-items span{display:flex;justify-content:center;align-items:center;gap:10px;color:var(--muted);font-size:12px;font-weight:700}.proof-items b{display:grid;place-items:center;width:29px;height:29px;border-radius:9px;background:var(--paper);border:1px solid var(--line);font-size:10px;color:#155eef}
.landing-story{padding-top:60px;padding-bottom:100px}.story-heading{max-width:690px;margin:0 auto 43px;text-align:center}.story-heading h2,.roles-intro h2,.privacy-copy h2,.cta-copy h2{font-size:clamp(32px,4vw,49px);line-height:1.08;letter-spacing:-.055em;margin:15px 0 14px}.story-heading p,.roles-intro>p,.privacy-copy>p,.cta-copy p{font-size:14px;line-height:1.8;color:var(--muted);margin:0}.step-art{height:155px;border-radius:14px;margin:15px 0 22px;background:linear-gradient(145deg,#f3f7ff,#eaf1ff);position:relative;overflow:hidden}.step-art-account{padding:27px 25px}.art-avatar{display:grid;place-items:center;width:31px;height:31px;border-radius:50%;background:#c9dcff;color:#155eef;font-size:11px;font-weight:900;margin-bottom:12px}.art-line{display:block;width:56%;height:6px;border-radius:8px;background:#cbd8eb;margin-top:7px}.art-line.line-wide{width:82%;background:#9ebcf3}.art-pill{position:absolute;right:17px;bottom:17px;padding:7px 10px;border-radius:8px;background:#fff;color:#155eef;font-size:9px;font-weight:800;box-shadow:0 5px 15px #234f8a10}.step-art-form{padding:25px 23px}.art-form-title{display:block;width:70%;height:8px;border-radius:8px;background:#9ebcf3;margin-bottom:18px}.art-choice{display:block;width:100%;height:22px;background:#fff;border:1px solid #dbe5f4;border-radius:7px;margin-top:7px}.art-choice.active{background:#e5efff;border-color:#8eb2f7;box-shadow:inset 3px 0 #155eef}.art-form-button{display:block;width:62px;height:17px;background:#155eef;border-radius:6px;margin:12px 0 0 auto}.step-art-insight{display:grid;place-items:center;background:linear-gradient(145deg,#edfbf5,#e1f7ed)}.art-bars{height:86px;display:flex;align-items:end;gap:8px}.art-bars i{display:block;width:15px;border-radius:5px 5px 2px 2px;background:#8adbb8}.art-bars i:nth-child(1){height:35%}.art-bars i:nth-child(2){height:57%}.art-bars i:nth-child(3){height:46%}.art-bars i:nth-child(4){height:78%;background:#20aa74}.art-bars i:nth-child(5){height:63%}.art-bars i:nth-child(6){height:92%;background:#20aa74}.art-bars i:nth-child(7){height:70%}.art-insight-note{position:absolute;bottom:12px;left:14px;font-size:9px;color:#26845e;font-weight:800}
.landing-roles-section{background:#f0f5fd;border-block:1px solid #e3ebf8;padding:85px 0}.roles-layout{display:grid;grid-template-columns:.9fr 1.1fr;gap:75px;align-items:center}.roles-intro h2{max-width:480px}.roles-intro>p{max-width:420px}.role-tabs{display:flex;flex-wrap:wrap;gap:7px;margin-top:27px}.role-tab{display:flex;align-items:center;gap:15px;padding:11px 14px;border:1px solid #dbe5f3;border-radius:11px;background:#fff;color:#6d7e95;font-size:12px;font-weight:750;transition:all .18s}.role-tab span{font-size:14px;opacity:.5}.role-tab:hover{border-color:#a9c3f3;color:#155eef}.role-tab.active{background:#155eef;border-color:#155eef;color:#fff;box-shadow:0 7px 18px #155eef25}.role-tab.active span{opacity:1}.role-detail{position:relative;padding:30px 32px;background:var(--paper);border:1px solid #e0e8f4;border-radius:22px;box-shadow:0 20px 55px #1a3a6810;min-height:355px}.role-detail:before{content:"";position:absolute;right:-1px;top:-1px;width:85px;height:85px;border-top:2px solid #8fb2ff;border-right:2px solid #8fb2ff;border-radius:0 22px 0 0;opacity:.8}.role-detail-top{display:flex;align-items:center;gap:11px}.role-detail-icon{display:grid;place-items:center;width:42px;height:42px;border-radius:13px;background:#eaf2ff;color:#155eef;font-size:22px}.role-detail-label{font-size:9px;letter-spacing:.13em;font-weight:900;color:#7f90a7}.role-detail h3{font-size:24px;line-height:1.2;letter-spacing:-.04em;margin:22px 0 10px}.role-detail>p{font-size:13px;line-height:1.8;color:var(--muted);margin:0;max-width:440px}.role-detail ul{list-style:none;padding:0;margin:20px 0 25px;display:grid;gap:11px}.role-detail li{display:flex;align-items:center;gap:10px;font-size:12px;color:var(--ink)}.role-detail li:before{content:"✓";display:grid;place-items:center;width:19px;height:19px;border-radius:50%;background:#e3f8ed;color:#138653;font-size:10px;font-weight:900;flex:none}.role-detail-foot{display:flex;align-items:center;gap:9px;border-top:1px solid var(--line);padding-top:16px;color:var(--muted);font-size:10px}.detail-check{display:grid;place-items:center;width:20px;height:20px;border-radius:50%;background:#e3f8ed;color:#138653;font-weight:900}.detail-arrow{margin-left:auto;color:#155eef;font-size:17px}
.landing-privacy{display:grid;grid-template-columns:.8fr 1.2fr;gap:85px;align-items:center;padding-top:105px;padding-bottom:100px}.privacy-visual{min-height:340px;display:grid;place-items:center;position:relative}.privacy-ring{position:absolute;border:1px solid #d7e5fb;border-radius:50%}.ring-a{width:285px;height:285px}.ring-b{width:345px;height:345px;border-style:dashed}.privacy-shield{position:relative;z-index:1;display:grid;place-items:center;width:142px;height:142px;border-radius:42px;background:linear-gradient(145deg,#eaf2ff,#f8fbff);color:#155eef;box-shadow:0 20px 45px #155eef17;transform:rotate(-7deg)}.privacy-shield svg{width:76px;height:76px}.privacy-float{position:absolute;z-index:2;bottom:34px;right:0;padding:11px 15px;background:var(--paper);border:1px solid var(--line);border-radius:12px;box-shadow:var(--shadow);font-size:10px;font-weight:800;color:var(--ink)}.privacy-copy h2{max-width:620px}.privacy-copy>p{max-width:630px}.privacy-points{display:grid;gap:17px;margin-top:26px}.privacy-points>div{display:flex;align-items:flex-start;gap:12px}.privacy-points>div>span{display:grid;place-items:center;width:24px;height:24px;border-radius:8px;background:#e1f8ed;color:#128353;font-size:12px;font-weight:900;flex:none}.privacy-points p{margin:0}.privacy-points strong{display:block;font-size:12px;color:var(--ink)}.privacy-points small{display:block;margin-top:4px;font-size:11px;line-height:1.65;color:var(--muted)}
.landing-cta{position:relative;overflow:hidden;display:flex;align-items:center;justify-content:space-between;gap:35px;padding:43px 48px;margin-bottom:70px;border-radius:26px;background:linear-gradient(110deg,#eaf2ff,#f5f8ff 58%,#e9f8f2);border:1px solid #dce8fb}.cta-pattern{position:absolute;right:28%;top:-150px;width:310px;height:310px;border:1px solid #cbdcff;border-radius:50%;box-shadow:0 0 0 35px #ffffff30,0 0 0 70px #ffffff20}.cta-copy,.cta-actions{position:relative;z-index:1}.cta-copy h2{font-size:clamp(30px,3.5vw,42px);margin:11px 0 10px}.cta-copy p{max-width:530px;font-size:12px}.cta-actions{display:flex;flex-direction:column;gap:9px;min-width:175px}.cta-actions .landing-btn{justify-content:space-between;min-height:44px}.footer-brand-mark{display:grid;place-items:center;width:31px;height:31px;background:#155eef;color:white;border-radius:10px;font-weight:900}.reveal-item{opacity:0;transform:translateY(18px);transition:opacity .7s ease,transform .7s cubic-bezier(.2,.7,.2,1)}.reveal-item.is-visible{opacity:1;transform:translateY(0)}@keyframes chipFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-8px)}}@keyframes scrollDot{0%{transform:translateY(0);opacity:1}100%{transform:translateY(9px);opacity:0}}
@media(max-width:980px){.landing-hero{grid-template-columns:1fr;gap:15px;padding-top:55px;padding-bottom:70px}.hero-copy{max-width:760px}.hero-product{min-height:470px;margin-top:0}.hero-copy h1{max-width:760px}.hero-scroll-hint{bottom:15px}.roles-layout{gap:38px}.landing-privacy{gap:45px}.cta-actions{min-width:160px}}
@media(max-width:700px){:root{--landing-shell-width:calc(100% - 30px)}.landing-hero{padding-top:40px;padding-bottom:57px;gap:10px;min-height:0}.landing-kicker,.landing-eyebrow{font-size:9px;letter-spacing:.1em}.hero-copy h1{font-size:clamp(39px,11vw,57px);margin:20px 0 16px;letter-spacing:-.06em}.hero-lead{font-size:14px;line-height:1.75}.hero-actions{margin-top:23px;display:grid;grid-template-columns:1fr 1fr}.landing-btn{min-height:47px;padding:0 13px;gap:9px;font-size:12px;border-radius:12px}.hero-trust{margin-top:20px;font-size:10px}.hero-product{min-height:370px;margin-inline:-5px}.product-glow{width:310px;height:310px}.orbit-one{width:310px;height:310px}.orbit-two{width:365px;height:365px}.mock-window{width:min(100%,420px);border-radius:17px}.mock-window-bar{height:38px;padding:0 11px}.mock-content{padding:18px 17px 15px}.mock-content h3{font-size:17px;margin-top:18px}.mock-content>p{font-size:10px}.mock-answer{padding:10px;font-size:10px}.mock-submit-row{font-size:8px}.float-chip{padding:8px 10px;gap:7px;border-radius:11px}.float-chip strong{font-size:9px}.float-chip small{font-size:8px}.chip-icon{width:25px;height:25px;border-radius:8px}.chip-top{right:0;top:7px}.chip-bottom{left:0;bottom:8px}.hero-scroll-hint{font-size:9px;bottom:8px}.landing-proof{padding:20px 0 35px}.landing-proof>p{font-size:8px;margin-bottom:16px}.proof-items{grid-template-columns:repeat(2,1fr);gap:11px}.proof-items span{justify-content:flex-start;font-size:10px}.proof-items b{width:25px;height:25px}.landing-story{padding-top:42px;padding-bottom:55px}.story-heading{text-align:left;margin-bottom:25px}.story-heading h2,.roles-intro h2,.privacy-copy h2{font-size:34px;margin:12px 0}.story-heading p,.roles-intro>p,.privacy-copy>p{font-size:12px}.step-art-account{padding:16px}.art-avatar{width:24px;height:24px;margin-bottom:8px}.art-line{height:4px;margin-top:5px}.art-pill{font-size:7px;padding:5px 7px;right:8px;bottom:9px}.step-art-form{padding:15px}.art-form-title{height:6px;margin-bottom:10px}.art-choice{height:16px;margin-top:5px}.art-form-button{height:12px;width:43px;margin-top:8px}.art-bars{height:64px;gap:5px}.art-bars i{width:9px}.art-insight-note{font-size:7px;left:8px;bottom:7px}.landing-roles-section{padding:50px 0}.roles-layout{grid-template-columns:1fr;gap:25px}.roles-intro h2{max-width:450px}.role-tabs{margin-top:20px;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px}.role-tab{justify-content:center;gap:5px;padding:10px 6px;font-size:10px}.role-tab span{display:none}.role-detail{padding:22px 20px;min-height:0;border-radius:18px}.role-detail h3{font-size:21px;margin:18px 0 8px}.role-detail>p{font-size:12px}.role-detail ul{margin:17px 0 20px;gap:9px}.role-detail li{font-size:11px}.landing-privacy{grid-template-columns:1fr;gap:24px;padding-top:54px;padding-bottom:52px}.privacy-visual{min-height:235px;order:2}.privacy-copy{order:1}.ring-a{width:205px;height:205px}.ring-b{width:250px;height:250px}.privacy-shield{width:108px;height:108px;border-radius:32px}.privacy-shield svg{width:61px;height:61px}.privacy-float{bottom:4px;right:5px}.privacy-points{gap:14px;margin-top:20px}.privacy-points small{font-size:10px}.landing-cta{display:block;padding:27px 22px;margin-bottom:38px;border-radius:20px}.cta-copy h2{font-size:34px;margin:12px 0 9px}.cta-copy p{font-size:12px}.cta-actions{display:grid;grid-template-columns:1fr 1fr;min-width:0;margin-top:20px;gap:8px}.cta-actions .landing-btn{font-size:10px;padding:0 10px;min-height:43px}.cta-pattern{right:-60px;top:-100px;width:240px;height:240px}}
@media(max-width:380px){:root{--landing-shell-width:calc(100% - 24px)}.hero-copy h1{font-size:37px}.hero-actions{grid-template-columns:1fr}.hero-product{min-height:330px}.mock-content{padding:15px 12px}.mock-content h3{font-size:15px}.float-chip small{max-width:130px}.role-tab{font-size:9px}.cta-actions{grid-template-columns:1fr}}
@media(prefers-reduced-motion:reduce){.landing-page *, .landing-page *:before,.landing-page *:after{animation:none!important;scroll-behavior:auto!important;transition:none!important}.reveal-item{opacity:1;transform:none}}
:root[data-theme="dark"] .landing-page .landing-roles-section{background:#101b2c;border-color:var(--line)}:root[data-theme="dark"] .landing-page .product-glow{background:radial-gradient(circle,#1c3154 0%,#15243b 45%,transparent 72%)}:root[data-theme="dark"] .landing-page .hero-orbit,:root[data-theme="dark"] .landing-page .privacy-ring{border-color:#2a4267}:root[data-theme="dark"] .landing-page .mock-window,:root[data-theme="dark"] .landing-page .role-detail,:root[data-theme="dark"] .landing-page .float-chip,:root[data-theme="dark"] .landing-page .landing-btn-light{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="dark"] .landing-page .mock-answer{background:#111c2c;border-color:var(--line);color:var(--ink)}:root[data-theme="dark"] .landing-page .mock-answer.selected{background:#1b2e4d;border-color:#527fc8;color:#c6dcff}:root[data-theme="dark"] .landing-page .mock-step,:root[data-theme="dark"] .landing-page .mock-lock{background:#182d27;color:#8be0b7}:root[data-theme="dark"] .landing-page .step-art-account,:root[data-theme="dark"] .landing-page .step-art-form{background:linear-gradient(145deg,#182943,#1b2d48)}:root[data-theme="dark"] .landing-page .step-art-insight{background:linear-gradient(145deg,#152f2b,#193d33)}:root[data-theme="dark"] .landing-page .art-pill,:root[data-theme="dark"] .landing-page .art-choice{background:#17263b;border-color:#2b405d}:root[data-theme="dark"] .landing-page .privacy-shield{background:linear-gradient(145deg,#1b2e4d,#17263d)}:root[data-theme="dark"] .landing-page .landing-cta{background:linear-gradient(110deg,#152642,#17253b 58%,#17352f);border-color:var(--line)}:root[data-theme="dark"] .landing-page .cta-pattern{border-color:#2a4267;box-shadow:0 0 0 35px #ffffff05,0 0 0 70px #ffffff03}:root[data-theme="dark"] .landing-page .proof-items b{background:var(--paper);border-color:var(--line)}
@media(prefers-color-scheme:dark){:root[data-theme="system"] .landing-page .landing-roles-section{background:#101b2c;border-color:var(--line)}:root[data-theme="system"] .landing-page .product-glow{background:radial-gradient(circle,#1c3154 0%,#15243b 45%,transparent 72%)}:root[data-theme="system"] .landing-page .hero-orbit,:root[data-theme="system"] .landing-page .privacy-ring{border-color:#2a4267}:root[data-theme="system"] .landing-page .mock-window,:root[data-theme="system"] .landing-page .role-detail,:root[data-theme="system"] .landing-page .float-chip,:root[data-theme="system"] .landing-page .landing-btn-light{background:var(--paper);border-color:var(--line);color:var(--ink)}:root[data-theme="system"] .landing-page .mock-answer{background:#111c2c;border-color:var(--line);color:var(--ink)}:root[data-theme="system"] .landing-page .mock-answer.selected{background:#1b2e4d;border-color:#527fc8;color:#c6dcff}:root[data-theme="system"] .landing-page .mock-step,:root[data-theme="system"] .landing-page .mock-lock{background:#182d27;color:#8be0b7}:root[data-theme="system"] .landing-page .step-art-account,:root[data-theme="system"] .landing-page .step-art-form{background:linear-gradient(145deg,#182943,#1b2d48)}:root[data-theme="system"] .landing-page .step-art-insight{background:linear-gradient(145deg,#152f2b,#193d33)}:root[data-theme="system"] .landing-page .art-pill,:root[data-theme="system"] .landing-page .art-choice{background:#17263b;border-color:#2b405d}:root[data-theme="system"] .landing-page .privacy-shield{background:linear-gradient(145deg,#1b2e4d,#17263d)}:root[data-theme="system"] .landing-page .landing-cta{background:linear-gradient(110deg,#152642,#17253b 58%,#17352f);border-color:var(--line)}:root[data-theme="system"] .landing-page .cta-pattern{border-color:#2a4267;box-shadow:0 0 0 35px #ffffff05,0 0 0 70px #ffffff03}:root[data-theme="system"] .landing-page .proof-items b{background:var(--paper);border-color:var(--line)}}

        .landing-hero{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;min-height:0;padding:62px 0 82px}
        .landing-hero:before{inset:230px 8% 100px;border-radius:42px}
        .hero-product{width:min(100%,780px);min-height:0;margin:0 auto;padding:25px 0 30px;transform:none}
        .product-glow{width:min(100%,680px);height:440px}
        .orbit-one{width:min(100%,720px);height:410px}
        .orbit-two{width:min(100%,790px);height:470px}
        .mock-window{width:min(100%,680px);border-radius:20px;transform:none;animation:heroLaptopFloat 7s ease-in-out infinite}
        .mock-window:hover{transform:translateY(-3px)}
        .mock-window:hover,.mock-window:focus-within{animation-play-state:paused}
        .laptop-base{position:relative;z-index:1;width:min(78%,560px);height:15px;margin-top:-1px;border:1px solid #bdcbe0;border-radius:0 0 12px 12px;background:linear-gradient(180deg,#e8edf5,#bfcada);box-shadow:0 14px 24px #19365c1a}
        .laptop-base:after{content:"";position:absolute;top:0;left:50%;width:20%;height:4px;transform:translateX(-50%);border-radius:0 0 6px 6px;background:#aebbd0}
        .mock-submit-row{gap:12px}
        .mock-submit-actions{display:flex;align-items:center;gap:8px}
        .mock-submit-row button{min-width:94px;cursor:pointer}
        .mock-submit-row button.mock-repeat{border:1px solid var(--line);background:var(--paper);color:var(--ink)}
        .mock-submit-row button[hidden]{display:none}
        .mock-scroll-summary{inset:44px 0 0}
        .hero-product.is-submitted .mock-content{opacity:0;transform:translateY(-14px);pointer-events:none}
        .hero-product.is-submitted .mock-scroll-summary{opacity:1;transform:translateY(0) scale(1);pointer-events:auto}
        .hero-product.is-submitted .float-chip:not(.chip-impact){opacity:0;pointer-events:none}
        .summary-reset{margin-top:8px;padding:9px 14px;border:0;border-radius:10px;background:#155eef;color:#fff;font-size:11px;font-weight:750;cursor:pointer;transition:transform .2s,background .2s}
        .summary-reset:hover{transform:translateY(-2px);background:#104cc8}
        .mock-product-caption{margin:0;text-align:center;color:var(--muted);font-size:11px}
        .hero-conversion{display:flex;flex-direction:column;align-items:center;gap:0}
        .hero-conversion .hero-actions{justify-content:center;margin-top:0}
        .hero-conversion .hero-trust{justify-content:center;margin-top:20px}
        .hero-scroll-hint{position:static;justify-content:center;margin-top:7px}
        .landing-hero.is-scrolled .hero-scroll-hint{opacity:1;transform:none}
        .back-to-top{position:fixed;right:24px;bottom:calc(84px + env(safe-area-inset-bottom));z-index:90;display:grid;place-items:center;width:46px;height:46px;border:1px solid var(--line);border-radius:14px;background:var(--paper);color:var(--brand);box-shadow:0 12px 28px #19305526;cursor:pointer;opacity:0;visibility:hidden;transform:translateY(12px);transition:opacity .22s,transform .22s,visibility .22s,background .18s}
        .back-to-top.is-visible{opacity:1;visibility:visible;transform:none}
        .back-to-top:hover{background:var(--brand);border-color:var(--brand);color:#fff;transform:translateY(-2px)}
        .back-to-top:focus-visible{outline:3px solid #8bb5f0;outline-offset:2px}
        @media(max-width:700px){.back-to-top{right:16px;bottom:calc(72px + env(safe-area-inset-bottom));width:42px;height:42px;border-radius:12px}}
        @keyframes heroLaptopFloat{0%,100%{transform:translateY(0)}50%{transform:translateY(-6px)}}
        @media(max-width:980px){.landing-hero{gap:10px;padding-top:48px;padding-bottom:65px}.landing-hero:before{inset:245px 4% 95px}.hero-product{width:min(100%,720px);min-height:0}.orbit-one{width:min(100%,660px);height:380px}.orbit-two{width:min(100%,730px);height:430px}}
        @media(max-width:700px){.landing-hero{gap:8px;padding-top:35px;padding-bottom:50px}.landing-hero:before{inset:250px 0 95px;border-radius:26px}.hero-copy h1{font-size:clamp(36px,9.5vw,54px);margin:19px auto 14px}.hero-product{width:100%;min-height:0;margin:0;padding:20px 0 26px}.product-glow{width:100%;height:330px}.orbit-one{width:100%;height:300px}.orbit-two{width:110%;height:355px}.mock-window{width:100%;border-radius:17px}.mock-window-bar{height:38px;padding:0 11px}.mock-content{padding:18px 17px 15px}.mock-content h3{font-size:17px;margin-top:18px}.mock-content>p{font-size:10px}.mock-answer{padding:10px;font-size:10px}.mock-submit-row{font-size:8px}.mock-submit-row button{min-width:78px;padding:9px 10px}.laptop-base{width:82%;height:12px}.mock-scroll-summary{gap:7px;padding:14px}.summary-success-mark{width:48px;height:48px;border-radius:16px}.summary-success-mark svg{width:24px;height:24px}.mock-scroll-summary h3{font-size:18px}.mock-scroll-summary p{font-size:10px}.summary-progress{width:min(100%,220px)}.summary-metrics{gap:22px}.summary-metrics strong{font-size:13px}.summary-bars{height:32px;gap:5px}.summary-bars i{width:7px}.hero-conversion .hero-actions{width:100%;display:grid;grid-template-columns:1fr 1fr}.hero-conversion .hero-trust{margin-top:17px}.hero-scroll-hint{font-size:9px}}
        @media(max-width:380px){.landing-hero:before{inset:265px 0 100px}.hero-copy h1{font-size:35px}.mock-content{padding:15px 12px}.mock-content h3{font-size:15px}.mock-submit-row{gap:6px}.mock-submit-actions{gap:5px}.mock-submit-row button{min-width:0;padding:8px}.mock-scroll-summary{gap:6px;padding:12px}}
        :root[data-theme="dark"] .landing-page .laptop-base{border-color:#31445f;background:linear-gradient(180deg,#344663,#1d2c41);box-shadow:0 14px 24px #0004}
        @media(prefers-color-scheme:dark){:root[data-theme="system"] .landing-page .laptop-base{border-color:#31445f;background:linear-gradient(180deg,#344663,#1d2c41);box-shadow:0 14px 24px #0004}}
        @media(max-width:899px){.brand.desktop-brand{display:none!important}}
        @view-transition{navigation:auto}::view-transition-old(root){animation:page-out .18s ease-in both}::view-transition-new(root){animation:page-in .24s cubic-bezier(.2,.7,.2,1) both}@keyframes page-out{to{opacity:0;transform:translateY(-5px)}}@keyframes page-in{from{opacity:0;transform:translateY(8px)}}@media(prefers-reduced-motion:reduce){::view-transition-old(root),::view-transition-new(root){animation:none!important}}
        .main{padding-top:34px}.main>*{animation:content-enter .48s cubic-bezier(.2,.7,.2,1) both}.main>*:nth-child(2){animation-delay:45ms}.main>*:nth-child(3){animation-delay:90ms}.main>*:nth-child(4){animation-delay:135ms}.main>*:nth-child(n+5){animation-delay:180ms}@keyframes content-enter{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}.page-heading{margin-bottom:26px}.page-heading h1{font-size:clamp(30px,3.4vw,40px);letter-spacing:-.055em}.page-heading p{font-size:14px}.welcome-banner{min-height:190px;padding:34px 38px;border:1px solid #ffffff24;border-radius:22px;background:radial-gradient(ellipse at 82% 10%,#ffffff24,transparent 38%),linear-gradient(112deg,#102e66 0%,#155eef 65%,#3979e8 100%);box-shadow:0 16px 36px #103c9124}.welcome-banner:before{right:200px;top:-205px}.banner-copy h2{font-size:clamp(25px,3vw,34px);letter-spacing:-.045em}.banner-copy p{max-width:570px;line-height:1.7}.banner-action{border:1px solid #d9e6ff;border-radius:12px;transition:transform .18s,background .18s}.banner-action:hover{transform:translateY(-2px);background:#f3f7ff}.stats-grid{gap:16px;margin-bottom:34px}.stat-card{min-height:106px;padding:20px;border-radius:17px;box-shadow:0 6px 22px #19305508}.stat-copy strong{font-size:29px}.section-heading{margin-bottom:17px}.section-heading h2{font-size:20px}.survey-grid{gap:16px}.survey-card{padding:21px;border-radius:17px;box-shadow:0 5px 18px #19305508;transition:transform .22s cubic-bezier(.2,.7,.2,1),box-shadow .22s,border-color .22s;animation:content-enter .48s cubic-bezier(.2,.7,.2,1) both}.survey-card:nth-child(2){animation-delay:55ms}.survey-card:nth-child(3){animation-delay:110ms}.survey-card:nth-child(4){animation-delay:165ms}.survey-card:hover{transform:translateY(-4px);box-shadow:0 14px 32px #19305516;border-color:#c6d7f3}.stat-card{transition:transform .2s ease,box-shadow .2s ease}.stat-card:hover{transform:translateY(-3px);box-shadow:0 12px 28px #19305512}.survey-card h3{font-size:17px;line-height:1.4}.survey-meta{color:var(--muted);line-height:1.5}.survey-card-footer{padding-top:3px}.btn-card{border-radius:10px}.empty-state{padding:48px 24px}.main>.section-heading{margin-top:6px}@media(max-width:899px){.main{padding-top:25px}.page-heading{margin-bottom:20px}.welcome-banner{min-height:0;padding:24px;border-radius:18px}.stats-grid{margin-bottom:27px}.stat-card{min-height:100px}.survey-card{padding:18px}}        @media(prefers-reduced-motion:reduce){.profile-panel:not([hidden]),.notification-panel.open{animation:none!important}.main>*,.survey-card{animation:none!important}.survey-card,.stat-card,.banner-action{transition:none}.survey-card:hover,.stat-card:hover,.banner-action:hover{transform:none}}
        @media(max-width:899px){.mobile-bottom.has-audit{grid-template-columns:repeat(5,minmax(0,1fr))}}
    </style>
    @if(!isset($user))
        @vite('resources/js/landing-hero.js')
        {{-- Section panduan (landing.guide) sementara tidak ditampilkan; aktifkan kembali bersama komponennya. --}}
        {{-- @vite('resources/js/landing-guide.js') --}}
    @endif
</head>
<body id="top">
@php
    $isLoggedIn = isset($user);
    $activeTab = $tab ?? 'beranda';
    $displayName = $isLoggedIn ? $user->name : null;
    $initials = $isLoggedIn ? collect(explode(' ', trim($displayName)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('') : 'LK';
    $availableCount = $availableCount ?? (isset($surveys) ? $surveys->count() : 0);
    $historyCount = $historyCount ?? (isset($history) ? $history->count() : 0);
    $navItems = [
        ['key' => 'beranda', 'label' => 'Beranda', 'path' => 'M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z'],
        ['key' => 'survei', 'label' => 'Survei', 'path' => 'M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01'],
        ['key' => 'riwayat', 'label' => 'Riwayat', 'path' => 'M3 12a9 9 0 1 0 2.64-6.36L3 8m0-5v5h5m4-1v5l3 2'],
        ['key' => 'bantuan', 'label' => 'Bantuan', 'path' => 'M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3m.1 4h.01M22 12a10 10 0 1 1-20 0 10 10 0 0 1 20 0z'],
    ];
    if ($isLoggedIn && ($canViewTemplateActivityLogs ?? false)) {
        $navItems[] = ['key' => 'audit', 'label' => 'Perubahan', 'path' => 'M12 8v4l3 2m6-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0z'];
    }
@endphp
<header class="topbar{{ $isLoggedIn ? '' : ' landing-topbar' }}">
    <div class="shell topbar-inner {{ $isLoggedIn ? 'logged-in' : '' }}">
        @if($isLoggedIn)
            <button type="button" class="mobile-identity profile-trigger" id="profileToggleMobile" aria-label="Buka menu profil" aria-expanded="false" aria-controls="profilePanel">
                <span class="avatar">@if(!empty($avatarUrl))<img src="{{ $avatarUrl }}" alt="Foto profil">@else{{ $initials }}@endif</span>
                <span class="profile-copy"><span class="greeting">{{ $greeting }}</span><strong>{{ $displayName }}</strong></span>
            </button>
            <a href="{{ route('home') }}" class="brand desktop-brand" aria-label="Kuesioner LKPP"><span class="brand-mark">LKPP</span><span class="brand-copy"><strong>Kuesioner LKPP</strong><span>Platform Kuesioner Uji Kompetensi</span></span></a>
        @else
            <a href="{{ route('home') }}" class="brand" aria-label="Kuesioner LKPP">
                <span class="brand-mark">LKPP</span><span class="brand-copy"><strong>Kuesioner LKPP</strong><span>Platform Kuesioner Uji Kompetensi</span></span>
            </a>
        @endif

        @if(!$isLoggedIn)
            <x-landing.section-nav variant="top" />
        @endif

        @if($isLoggedIn)
            <nav class="desktop-nav" aria-label="Navigasi utama">
                @foreach($navItems as $item)
                    <a class="nav-link {{ $activeTab === $item['key'] ? 'active' : '' }}" href="{{ route('home', ['tab' => $item['key']]) }}">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $item['path'] }}"/></svg>{{ $item['label'] }}
                    </a>
                @endforeach
            </nav>
            <div class="header-actions">
                <div class="notification-wrap">
                    <button class="icon-btn" id="notificationToggle" type="button" aria-label="Buka notifikasi" aria-expanded="false">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
                        @if($availableCount > 0)<span class="notification-dot"></span>@endif
                    </button>
                    <div class="notification-panel" id="notificationPanel" role="status">
                        <strong>Notifikasi</strong>
                        @if($availableCount > 0)
                            <p>Anda memiliki {{ $availableCount }} kuesioner yang dapat diisi. Periksa tenggat pada setiap kegiatan.</p>
                            <p><a class="text-link" href="{{ route('home', ['tab' => 'survei']) }}">Lihat kuesioner <span aria-hidden="true">→</span></a></p>
                        @else
                            <p>Belum ada notifikasi baru. Kegiatan yang ditugaskan kepada Anda akan muncul di sini.</p>
                        @endif
                    </div>
                </div>
                <div class="profile-menu-wrap desktop-profile">
                    <button type="button" class="profile-trigger desktop-profile-trigger" id="profileToggleDesktop" aria-label="Buka menu profil" aria-expanded="false" aria-controls="profilePanel">
                        <span class="avatar">@if(!empty($avatarUrl))<img src="{{ $avatarUrl }}" alt="Foto profil">@else{{ $initials }}@endif</span>
                        <svg class="profile-chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                    </button>
                </div>
            </div>
        @else
            <div class="header-actions guest-actions-top">
                <a class="nav-signin" href="{{ route('portal.login') }}"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4M10 17l5-5-5-5M15 12H3"/></svg><span>Masuk</span></a>
                <a class="btn btn-primary nav-cta" href="{{ route('portal.register') }}">Daftar <span class="nav-cta-arrow" aria-hidden="true">→</span></a>
            </div>
            <span class="topbar-progress" aria-hidden="true"></span>
        @endif
    </div>
    @if($isLoggedIn)
        <div class="profile-panel" id="profilePanel" aria-label="Menu profil" hidden>
            <div class="profile-panel-head"><span class="avatar">@if(!empty($avatarUrl))<img src="{{ $avatarUrl }}" alt="">@else{{ $initials }}@endif</span><div><strong>{{ $displayName }}</strong><span>{{ $user->email }}</span></div></div>
            <div class="profile-panel-section"><span class="menu-caption">Tampilan</span><div class="theme-options" role="group" aria-label="Pilih tema"><button type="button" class="theme-option" data-theme-choice="light"><span aria-hidden="true">☀</span> Terang</button><button type="button" class="theme-option" data-theme-choice="dark"><span aria-hidden="true">☾</span> Gelap</button><button type="button" class="theme-option" data-theme-choice="system"><span aria-hidden="true">◐</span> Sistem</button></div></div>
            <button type="button" class="profile-menu-item" id="editProfileToggle"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg> Edit profil</button>
            <div class="profile-panel-divider"></div>
            <form method="post" action="{{ route('portal.logout') }}">@csrf<button type="submit" class="profile-menu-item logout-item"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/></svg> Keluar</button></form>
        </div>
        <div class="modal-backdrop" id="profileModal" hidden><section class="profile-modal" role="dialog" aria-modal="true" aria-labelledby="profileModalTitle"><div class="modal-head"><div><span class="eyebrow">Pengaturan akun</span><h2 id="profileModalTitle">Edit profil</h2></div><button type="button" class="modal-close" id="profileModalClose" aria-label="Tutup">×</button></div><form method="post" action="{{ route('portal.profile.update') }}" class="profile-form">@csrf @method('put')@if($errors->any())<div class="profile-errors" role="alert">{{ $errors->first() }}</div>@endif<label>Nama lengkap<input type="text" name="name" maxlength="255" required value="{{ old('name', $user->name) }}"></label><label>Email<input type="email" name="email" maxlength="255" required value="{{ old('email', $user->email) }}"></label><label>Nomor telepon <span>(opsional)</span><input type="tel" name="phone" maxlength="30" value="{{ old('phone', $user->phone ?? '') }}"></label><div class="modal-actions"><button type="button" class="btn btn-secondary" id="profileModalCancel">Batal</button><button type="submit" class="btn btn-primary">Simpan perubahan</button></div></form></section></div>
    @endif
</header>

@if(!$isLoggedIn)
    <main class="landing-page">
        <x-landing.hero />
        {{-- Section "Tata kelola operasional terstruktur & transparan" sementara tidak ditampilkan. Komponen tetap ada di resources/views/components/landing/guide.blade.php. --}}
        {{-- <x-landing.guide /> --}}

        <section class="landing-proof landing-shell reveal-item" aria-label="Manfaat platform">
            <p>DIRANCANG UNTUK PENGALAMAN YANG LEBIH BAIK</p>
            <div class="proof-items"><span><b>01</b> Akses terpusat</span><span><b>02</b> Status yang jelas</span><span><b>03</b> Privasi diperhatikan</span><span><b>04</b> Mudah dari ponsel</span></div>
        </section>

        <section class="landing-story landing-shell" id="cara-kerja" data-story>
            <div class="story-heading"><span class="landing-eyebrow">Sederhana dari awal</span><h2>Dari pengalaman nyata, menjadi <em>perbaikan nyata.</em></h2><p>KUK membantu menghubungkan masukan pengguna dengan evaluasi kegiatan secara lebih tertata.</p></div>
            <div class="story-deck" data-story-deck>
                <div class="deck-stage" data-deck-stage tabindex="0" role="region" aria-roledescription="carousel" aria-label="Tiga langkah menggunakan KUK. Gunakan tombol panah, seret, atau geser kartu untuk berpindah.">
                    <div class="deck-glow" aria-hidden="true"></div>
                    <article class="deck-card" data-deck-card data-pos="0" style="--j:0deg" aria-roledescription="slide" aria-label="Kartu 1 dari 3" data-label="Kartu Akses" data-caption="Pintu masuk Anda ke portal. Cukup satu akun Google atau email untuk membuka kuesioner yang memang ditugaskan kepada Anda.">
                        <span class="deck-card-pin" data-deck-pin aria-hidden="true"></span>
                        <header class="deck-card-head"><span class="deck-card-chip">Langkah 01</span><span class="deck-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="3.6"/><path d="M4.8 20a7.2 7.2 0 0 1 14.4 0"/></svg></span></header>
                        <div class="step-art step-art-account"><span class="art-avatar">U</span><span class="art-line line-wide"></span><span class="art-line"></span><span class="art-pill">Akun Anda</span></div>
                        <h3>Masuk dengan mudah</h3>
                        <p>Gunakan satu akun untuk melihat kuesioner atau kegiatan yang memang tersedia untuk Anda.</p>
                    </article>
                    <article class="deck-card" data-deck-card data-pos="1" style="--j:1.5deg" aria-roledescription="slide" aria-label="Kartu 2 dari 3" aria-hidden="true" data-label="Kartu Kuesioner" data-caption="Tempat Anda memberi penilaian. Pilih jawaban sesuai pengalaman, tinjau kembali, lalu kirim dalam beberapa langkah singkat.">
                        <span class="deck-card-pin" data-deck-pin aria-hidden="true"></span>
                        <header class="deck-card-head"><span class="deck-card-chip">Langkah 02</span><span class="deck-card-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="3.5" width="14" height="17" rx="2.5"/><path d="m8.6 12.2 2.2 2.2 4.6-4.6"/></svg></span></header>
                        <div class="step-art step-art-form"><span class="art-form-title"></span><span class="art-choice active"></span><span class="art-choice"></span><span class="art-choice"></span><span class="art-form-button"></span></div>
                        <h3>Berikan masukan</h3>
                        <p>Isi pertanyaan sesuai pengalaman. Periksa jawaban, lalu kirim dengan alur yang jelas.</p>
                    </article>
                    <article class="deck-card" data-deck-card data-pos="2" style="--j:-1deg" aria-roledescription="slide" aria-label="Kartu 3 dari 3" aria-hidden="true" data-label="Kartu Ringkasan" data-caption="Rekap partisipasi yang dibaca pengelola untuk menentukan kegiatan mana yang perlu ditindaklanjuti.">
                        <span class="deck-card-pin" data-deck-pin aria-hidden="true"></span>
                        <header class="deck-card-head"><span class="deck-card-chip is-green">Langkah 03</span><span class="deck-card-icon is-green" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 20h16"/><path d="M7 16v-4"/><path d="M12 16V7"/><path d="M17 16v-6"/></svg></span></header>
                        <div class="step-art step-art-insight"><div class="art-bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div><span class="art-insight-note">Ringkasan respons</span></div>
                        <h3>Bantu evaluasi layanan</h3>
                        <p>Ringkasan partisipasi membantu pengelola mengetahui kegiatan yang perlu ditindaklanjuti.</p>
                    </article>
                </div>
                <div class="deck-callout">
                    <div class="deck-note" data-deck-note aria-live="polite">
                        <span class="deck-note-kicker"><span class="deck-note-anchor" data-deck-anchor aria-hidden="true"></span><span><b data-deck-current>01</b> / 03</span></span>
                        <strong class="deck-note-label" data-deck-label>Kartu Akses</strong>
                        <p class="deck-note-caption" data-deck-caption>Pintu masuk Anda ke portal. Cukup satu akun Google atau email untuk membuka kuesioner yang memang ditugaskan kepada Anda.</p>
                    </div>
                    <div class="deck-controls">
                        <button type="button" class="deck-arrow" data-deck-prev aria-label="Kartu sebelumnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 6-6 6 6 6"/></svg></button>
                        <div class="deck-dots">
                            <button type="button" class="deck-dot is-active" data-deck-dot aria-label="Kartu 1: Kartu Akses" aria-current="true"></button>
                            <button type="button" class="deck-dot" data-deck-dot aria-label="Kartu 2: Kartu Kuesioner"></button>
                            <button type="button" class="deck-dot" data-deck-dot aria-label="Kartu 3: Kartu Ringkasan"></button>
                        </div>
                        <button type="button" class="deck-arrow" data-deck-next aria-label="Kartu berikutnya"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg></button>
                        <button type="button" class="deck-toggle" data-deck-toggle aria-pressed="true" aria-label="Jeda putar otomatis"><svg class="icon-pause" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="7" y="6" width="3.4" height="12" rx="1"/><rect x="13.6" y="6" width="3.4" height="12" rx="1"/></svg><svg class="icon-play" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.8v12.4a1 1 0 0 0 1.5.86l10-6.2a1 1 0 0 0 0-1.72l-10-6.2A1 1 0 0 0 8 5.8Z"/></svg></button>
                    </div>
                    <p class="deck-hint"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11V5.5a1.5 1.5 0 0 1 3 0V11"/><path d="M12 10.5V9a1.5 1.5 0 0 1 3 0v2"/><path d="M15 10.5a1.5 1.5 0 0 1 3 0V15a6 6 0 0 1-6 6h-.6a6 6 0 0 1-4.9-2.6L4.3 15a1.5 1.5 0 0 1 2.4-1.8L9 15.5"/></svg>Seret atau geser kartu untuk melihat langkah berikutnya</p>
                </div>
                <svg class="deck-leader" data-deck-leader aria-hidden="true"><path pathLength="1"/><circle class="deck-leader-end" r="4"/></svg>
            </div>
        </section>

        <x-landing.roles />

        <section class="landing-privacy landing-shell" id="privasi" data-privacy>
            <div class="privacy-visual" data-privacy-visual data-scene="0" aria-hidden="true">
                <div class="privacy-ring ring-a"></div><div class="privacy-ring ring-b"></div>
                <div class="privacy-pulse" data-privacy-pulse></div>
                <div class="privacy-scene scene-secret">
                    <div class="secret-lane lane-plain">
                        <span class="secret-chip" style="--row:-1;--delay:0s">Sangat baik</span>
                        <span class="secret-chip" style="--row:0;--delay:-1.6s">Perlu diperjelas</span>
                        <span class="secret-chip" style="--row:1;--delay:-3.2s">Cukup mudah</span>
                    </div>
                    <div class="secret-lane lane-masked">
                        <span class="secret-chip is-masked" style="--row:-1;--delay:0s"><i></i>••••••</span>
                        <span class="secret-chip is-masked" style="--row:0;--delay:-1.6s"><i></i>•••••••••</span>
                        <span class="secret-chip is-masked" style="--row:1;--delay:-3.2s"><i></i>•••••••</span>
                    </div>
                </div>
                <div class="privacy-scene scene-monitor">
                    <div class="privacy-meter">
                        <small>Respons masuk</small>
                        <strong data-privacy-count>128</strong>
                        <span class="meter-bar"><i></i></span>
                        <span class="meter-rows"><i></i><i></i><i></i></span>
                        <span class="meter-lock"><i></i>Isi jawaban tersembunyi</span>
                    </div>
                </div>
                <div class="privacy-scene scene-reminder">
                    <div class="privacy-toast">
                        <span class="toast-bell"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9.5a6 6 0 0 1 12 0c0 4.5 1.6 6.2 2.2 6.8H3.8C4.4 15.7 6 14 6 9.5Z"/><path d="M10 19.5a2.2 2.2 0 0 0 4 0"/></svg></span>
                        <span class="toast-copy"><strong>Pengingat ramah</strong><small>Kuesioner ditutup 3 hari lagi</small></span>
                    </div>
                    <span class="reminder-date"><b>3</b>hari</span>
                </div>
                <div class="privacy-shield"><svg viewBox="0 0 64 64" fill="none" aria-hidden="true"><path d="M32 7 51 14v15c0 13-8.2 22.4-19 28C21.2 51.4 13 42 13 29V14L32 7Z" fill="currentColor" opacity=".13"/><path d="M32 7 51 14v15c0 13-8.2 22.4-19 28C21.2 51.4 13 42 13 29V14L32 7Z" stroke="currentColor" stroke-width="2.5"/><path class="shield-check" pathLength="1" d="m23 31 6 6 13-14" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg></div>
                <span class="privacy-float" data-privacy-label>Jawaban dianonimkan</span>
            </div>
            <div class="privacy-copy"><span class="landing-eyebrow">Kepercayaan lebih dulu</span><h2>Masukan Anda untuk evaluasi, <em>bukan untuk menekan.</em></h2><p>Kuesioner digunakan untuk memahami pengalaman dan meningkatkan kualitas pelaksanaan kegiatan. Pengisian tidak seharusnya memengaruhi nilai ujian atau kelulusan.</p>
                <div class="privacy-points" data-privacy-points>
                    <button type="button" class="privacy-point is-active" data-privacy-point data-label="Jawaban dianonimkan" aria-pressed="true"><span class="point-check">✓</span><span class="point-copy"><strong>Jawaban rahasia tetap rahasia</strong><small>Pengawas dan penyelenggara tidak boleh melihat jawaban individu yang dijanjikan rahasia.</small></span></button>
                    <button type="button" class="privacy-point" data-privacy-point data-label="Hanya jumlah respons" aria-pressed="false"><span class="point-check">✓</span><span class="point-copy"><strong>Partisipasi dipantau secara wajar</strong><small>Petugas dapat melihat jumlah respons, bukan isi jawaban rahasia.</small></span></button>
                    <button type="button" class="privacy-point" data-privacy-point data-label="Pengingat tanpa tekanan" aria-pressed="false"><span class="point-check">✓</span><span class="point-copy"><strong>Pengingat yang sopan</strong><small>Informasi tenggat membantu Anda mengatur waktu tanpa tekanan yang tidak perlu.</small></span></button>
                </div>
                <p class="privacy-hint">Pilih salah satu poin untuk melihat contohnya.</p>
            </div>
        </section>

        <x-landing.faq />

        <section class="landing-cta landing-shell" data-cta><div class="cta-pattern" aria-hidden="true"></div><div class="cta-spotlight" aria-hidden="true"></div><div class="cta-orbs" aria-hidden="true"><i></i><i></i><i></i></div><div class="cta-copy"><span class="landing-eyebrow">Mulai saat Anda siap</span><h2>Setiap masukan punya <em>arti.<svg class="cta-underline" viewBox="0 0 120 14" preserveAspectRatio="none" aria-hidden="true"><path pathLength="1" d="M3 9c20-5 48-7 70-5s32 3 44 1"/></svg></em></h2><p>Masuk untuk melihat kegiatan yang tersedia, atau buat akun jika Anda belum terdaftar.</p></div><div class="cta-actions"><a href="{{ route('portal.login') }}" class="landing-btn landing-btn-primary">Masuk ke akun <span>↗</span></a><a href="{{ route('portal.register') }}" class="landing-btn landing-btn-light">Buat akun baru <span>→</span></a></div></section>
        <x-landing.footer />
        <button type="button" class="back-to-top" id="backToTop" aria-label="Kembali ke atas" title="Kembali ke atas">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5m-6 6 6-6 6 6"/></svg>
        </button>
        <script>
            (() => {
                const button = document.getElementById('backToTop');
                if (!button) return;
                let ticking = false;
                let lastY = window.scrollY;
                const toggle = () => {
                    ticking = false;
                    const y = window.scrollY;
                    const atBottom = Math.ceil(y + window.innerHeight) >= document.documentElement.scrollHeight - 2;
                    const scrollingUp = y < lastY && y > 120;
                    lastY = y;
                    button.classList.toggle('is-visible', y > 0 && (atBottom || scrollingUp));
                };
                const requestToggle = () => {
                    if (!ticking) {
                        ticking = true;
                        window.requestAnimationFrame(toggle);
                    }
                };
                button.addEventListener('click', () => {
                    window.scrollTo({ top: 0, behavior: 'instant' });
                    button.classList.remove('is-visible');
                    lastY = 0;
                });
                window.addEventListener('scroll', requestToggle, { passive: true });
                window.addEventListener('resize', requestToggle, { passive: true });
            })();
        </script>
    </main>
    <x-landing.section-nav variant="bottom" />
@else
    <main class="shell main">
        @if(session('status'))<div class="portal-flash" role="status">{{ session('status') }}</div>@endif
        @if($errors->any())<div class="portal-flash" role="alert" style="background:#fff1f1;border-color:#f1b4b4;color:#a11b1b">{{ $errors->first() }}</div>@endif
        @if($activeTab === 'beranda')
            <div class="page-heading"><div><span class="eyebrow">Ruang kerja Anda</span><h1>Beranda</h1><p>Pantau kegiatan dan selesaikan kuesioner Anda di sini.</p></div><span class="date-chip"><svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>{{ now()->translatedFormat('l, d F Y') }}</span></div>
            <section class="welcome-banner"><div class="banner-copy"><span class="mini">{{ $greeting }}, {{ explode(' ', trim($displayName))[0] }} 👋</span><h2>Ayo selesaikan kuesioner Anda.</h2><p>Pastikan jawaban sudah lengkap sebelum tenggat berakhir. Semua kegiatan aktif dan riwayat pengisian dapat Anda temukan di sini.</p></div><a class="banner-action" href="{{ route('home', ['tab' => 'survei']) }}">Lihat kuesioner <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14m-7-7 7 7-7 7"/></svg></a></section>
            <section class="stats-grid" aria-label="Ringkasan kegiatan"><article class="stat-card"><span class="stat-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></span><span class="stat-copy"><span>Perlu diisi</span><strong>{{ $availableCount }}</strong></span></article><article class="stat-card"><span class="stat-icon green"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/><circle cx="12" cy="12" r="10"/></svg></span><span class="stat-copy"><span>Selesai dikirim</span><strong>{{ $historyCount }}</strong></span></article><article class="stat-card"><span class="stat-icon amber"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></span><span class="stat-copy"><span>Kegiatan aktif</span><strong>{{ $activeProgramCount ?? 0 }}</strong></span></article></section>
            <section><div class="section-heading"><div><h2>Kuesioner yang perlu diisi</h2><p>Mulai dari kegiatan yang masih terbuka.</p></div><a class="text-link" href="{{ route('home', ['tab' => 'survei']) }}">Lihat semua <span aria-hidden="true">→</span></a></div>
                @if($surveys->isEmpty())<div class="empty-state"><span class="empty-icon"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span><h3>Semua sudah terkendali</h3><p>Saat ini tidak ada kuesioner aktif yang perlu Anda isi. Jika ada penugasan baru, kuesioner akan muncul di halaman ini.</p></div>
                @else<div class="survey-grid">@foreach($surveys->take(4) as $program)<article class="survey-card"><div class="survey-card-top"><span class="survey-symbol"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></span><span class="status-pill">Dapat diisi</span></div><h3>{{ $program->name }}</h3><p class="survey-description">{{ $program->description ?: 'Silakan lengkapi kuesioner untuk kegiatan ini sesuai instruksi yang tersedia.' }}</p><div class="survey-meta"><span class="meta-item"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg>{{ $program->questionnaireType?->name ?: 'Kuesioner' }}</span><span class="meta-item"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 10h18"/></svg>{{ $program->questionnaireLevel?->name ?: 'Kegiatan' }}</span></div><div class="survey-card-footer"><span class="deadline">Tenggat<strong>{{ $program->ends_at?->translatedFormat('d M Y, H.i') ?: 'Tidak ditentukan' }}</strong></span><a class="btn btn-primary btn-card" href="{{ route('portal.program.open', $program) }}">Isi kuesioner <span aria-hidden="true">→</span></a></div></article>@endforeach</div>@endif
            </section>
        @elseif($activeTab === 'survei')
            <div class="page-heading"><div><span class="eyebrow">Daftar kegiatan</span><h1>Survei & Kuesioner</h1><p>Semua kuesioner aktif yang tersedia sesuai peran Anda.</p></div><span class="date-chip">{{ $surveys->count() }} perlu diisi</span></div>
            @if($surveys->isEmpty())<div class="empty-state"><span class="empty-icon"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m9 11 3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></span><h3>Belum ada kuesioner untuk diisi</h3><p>Kuesioner yang dibuka oleh penyelenggara akan otomatis tampil di sini.</p></div>@else<div class="survey-grid">@foreach($surveys as $program)<article class="survey-card"><div class="survey-card-top"><span class="survey-symbol"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01"/></svg></span><span class="status-pill">Dapat diisi</span></div><h3>{{ $program->name }}</h3><p class="survey-description">{{ $program->description ?: 'Silakan lengkapi kuesioner untuk kegiatan ini.' }}</p><div class="survey-meta"><span class="meta-item">{{ $program->questionnaireType?->name ?: 'Kuesioner' }}</span><span class="meta-item">{{ $program->questionnaireLevel?->name ?: 'Program' }}</span><span class="meta-item">{{ $program->location ?: 'Online' }}</span></div><div class="survey-card-footer"><span class="deadline">Tenggat<strong>{{ $program->ends_at?->translatedFormat('d M Y, H.i') ?: 'Tidak ditentukan' }}</strong></span><a class="btn btn-primary btn-card" href="{{ route('portal.program.open', $program) }}">Isi kuesioner <span aria-hidden="true">→</span></a></div></article>@endforeach</div>{{ $surveys->links() }}@endif
        @elseif($activeTab === 'riwayat')
            <div class="page-heading"><div><span class="eyebrow">Aktivitas Anda</span><h1>Riwayat Pengisian</h1><p>Daftar kuesioner yang telah Anda kirimkan.</p></div><span class="date-chip">{{ $historyCount }} terkirim</span></div>
            @if($history->isEmpty())<div class="empty-state"><span class="empty-icon"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg></span><h3>Riwayat masih kosong</h3><p>Kuesioner yang berhasil dikirim akan tercatat di sini.</p><a class="btn btn-primary" href="{{ route('home', ['tab' => 'survei']) }}">Cari kuesioner</a></div>@else<div class="content-card"><div class="table-wrap"><table class="history-table"><thead><tr><th>Kegiatan</th><th>Jenis kuesioner</th><th>Tanggal dikirim</th><th>Status</th></tr></thead><tbody>@foreach($history as $submission)<tr><td><strong>{{ $submission->assessmentSession?->name ?: $submission->formVersion?->form?->name ?: 'Kuesioner' }}</strong><span style="font-size:11px;color:#7b8aa0">{{ $submission->assessmentSession?->code ?: '—' }}</span></td><td>{{ ucfirst($submission->respondent_type) }}</td><td>{{ $submission->submitted_at?->translatedFormat('d M Y, H.i') ?: '—' }}</td><td><span class="status-pill">Terkirim</span></td></tr>@endforeach</tbody></table></div></div>@endif
        @elseif($activeTab === 'audit')
            <div class="page-heading">
                <div><span class="eyebrow">Audit template</span><h1>Riwayat Perubahan Template</h1><p>Riwayat hanya mencakup template untuk sesi yang ditugaskan kepada Anda.</p></div>
                @if($auditFormId)
                    <a class="btn btn-secondary" href="{{ route('home', ['tab' => 'audit']) }}">Semua template</a>
                @endif
            </div>
            @if($templateActivityLogs->isEmpty())
                <div class="empty-state"><span class="empty-icon"><svg width="23" height="23" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 2"/></svg></span><h3>Belum ada riwayat perubahan</h3><p>Perubahan template pada sesi yang menjadi tanggung jawab Anda akan tercatat di sini.</p></div>
            @else
                <div class="content-card">
                    <div class="table-wrap">
                        <table class="history-table">
                            <thead><tr><th>Template / Sesi</th><th>Aktivitas</th><th>Dilakukan oleh</th><th>Waktu</th></tr></thead>
                            <tbody>
                                @foreach($templateActivityLogs as $activityLog)
                                    <tr>
                                        <td>
                                            <strong>
                                                @if($activityLog->survey_form_id)
                                                    <a class="text-link" href="{{ route('home', ['tab' => 'audit', 'form_id' => $activityLog->survey_form_id]) }}">{{ $activityLog->survey_form_name }}</a>
                                                @else
                                                    {{ $activityLog->survey_form_name }}
                                                @endif
                                            </strong>
                                            <span style="font-size:11px;color:#7b8aa0">{{ $activityLog->assessmentSession?->name ?: 'Template master' }}</span>
                                        </td>
                                        <td>{{ $activityLog->summary }}</td>
                                        <td>{{ $activityLog->actor_name }}</td>
                                        <td>{{ $activityLog->created_at?->translatedFormat('d M Y, H:i:s') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                {{ $templateActivityLogs->links() }}
            @endif
        @else
            <div class="page-heading"><div><span class="eyebrow">Pusat bantuan</span><h1>Bantuan & Panduan</h1><p>Temukan jawaban atau hubungi pengelola jika mengalami kendala.</p></div></div>
            <section class="help-grid"><article class="help-card"><span class="stat-icon"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 18h.01M9.1 9a3 3 0 0 1 5.8 1c0 2-3 3-3 3m7.1 7H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v13a2 2 0 0 1-2 2z"/></svg></span><h3>Panduan pengisian</h3><p>Pilih menu Survei, buka kegiatan yang tersedia, lalu isi setiap pertanyaan dengan teliti. Periksa kembali jawaban sebelum mengirim.</p></article><article class="help-card"><span class="stat-icon green"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg></span><h3>Hubungi pengelola</h3><p>Jika penugasan tidak muncul atau Anda mengalami masalah akses, hubungi penyelenggara kegiatan atau administrator KUK.</p></article></section>
            <section class="faq-list"><details><summary>Saya tidak melihat kuesioner yang seharusnya diisi.</summary><p>Pastikan akun Anda sudah disetujui, program telah dibuka, dan Anda menggunakan akun yang sesuai dengan peran penugasan.</p></details><details><summary>Saya tidak bisa masuk ke akun.</summary><p>Periksa kembali email dan kata sandi. Jika akun Pelaksana atau Pengawas baru didaftarkan, tunggu persetujuan administrator.</p></details><details><summary>Apakah jawaban yang sudah dikirim bisa diubah?</summary><p>Kebijakan perubahan jawaban mengikuti ketentuan penyelenggara. Hubungi pengelola kegiatan jika perlu melakukan koreksi.</p></details><details><summary>Bagaimana data dan jawaban saya digunakan?</summary><p>Jawaban digunakan untuk kebutuhan evaluasi dan pelaporan sesuai tujuan kegiatan. Jangan membagikan tautan akses atau informasi akun kepada orang lain.</p></details></section>
        @endif
        <footer class="footer"><span>© {{ now()->year }} KUK · Platform Kuesioner</span><span>Gunakan akun Anda secara bertanggung jawab.</span></footer>
    </main>
    <nav class="mobile-bottom {{ $canViewTemplateActivityLogs ? 'has-audit' : '' }}" aria-label="Navigasi bawah">
        @foreach($navItems as $item)
            <a class="bottom-link {{ $activeTab === $item['key'] ? 'active' : '' }}" href="{{ route('home', ['tab' => $item['key']]) }}" {{ $activeTab === $item['key'] ? 'aria-current=page' : '' }}>
                <span class="bottom-link-indicator" aria-hidden="true"></span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ $item['path'] }}"/></svg><span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </nav>
@endif
<script>
    (() => {
        const notificationToggle = document.getElementById('notificationToggle');
        const notificationPanel = document.getElementById('notificationPanel');
        const profilePanel = document.getElementById('profilePanel');
        const profileToggles = [document.getElementById('profileToggleMobile'), document.getElementById('profileToggleDesktop')].filter(Boolean);
        const profileModal = document.getElementById('profileModal');
        const hidePanel = (panel, className) => {
            if (!panel || panel.hidden) return;
            panel.classList.remove(className);
            panel.classList.add('is-closing');
            window.setTimeout(() => {
                panel.hidden = true;
                panel.classList.remove('is-closing');
            }, 140);
        };
        const closeProfilePanel = () => {
            hidePanel(profilePanel, 'is-open');
            profileToggles.forEach(button => button.setAttribute('aria-expanded', 'false'));
        };
        profileToggles.forEach(button => button.addEventListener('click', (event) => {
            event.stopPropagation();
            const open = profilePanel.hidden;
            profilePanel.hidden = !open;
            profileToggles.forEach(toggle => toggle.setAttribute('aria-expanded', String(open)));
            if (open) profilePanel.classList.remove('is-closing');
            if (notificationPanel) {
                notificationPanel.classList.remove('is-open');
                notificationPanel.classList.remove('open');
            }
        }));
        if (notificationToggle && notificationPanel) {
            notificationToggle.addEventListener('click', () => {
                const open = !notificationPanel.classList.contains('open');
                notificationPanel.classList.toggle('open', open);
                notificationPanel.classList.remove('is-closing');
                notificationToggle.setAttribute('aria-expanded', String(open));
                closeProfilePanel();
            });
        }
        document.addEventListener('click', (event) => {
            if (profilePanel && !event.target.closest('#profilePanel') && !event.target.closest('#profileToggleMobile') && !event.target.closest('#profileToggleDesktop')) closeProfilePanel();
            if (notificationPanel && !event.target.closest('.notification-wrap')) {
                hidePanel(notificationPanel, 'open');
                notificationToggle?.setAttribute('aria-expanded', 'false');
            }
        });
        const applyTheme = (theme) => {
            document.documentElement.dataset.theme = theme;
            try { localStorage.setItem('kuk-theme', theme); } catch (_) {}
            document.querySelectorAll('[data-theme-choice]').forEach(button => {
                button.classList.toggle('selected', button.dataset.themeChoice === theme);
                button.setAttribute('aria-pressed', String(button.dataset.themeChoice === theme));
            });
        };
        let savedTheme = 'system';
        try { savedTheme = localStorage.getItem('kuk-theme') || 'system'; } catch (_) {}
        applyTheme(savedTheme);
        if (profileModal && {{ $errors->any() ? 'true' : 'false' }}) profileModal.hidden = false;
        document.querySelectorAll('[data-theme-choice]').forEach(button => button.addEventListener('click', () => applyTheme(button.dataset.themeChoice)));
        const editProfileToggle = document.getElementById('editProfileToggle');
        const closeModal = () => { if (profileModal) profileModal.hidden = true; };
        editProfileToggle?.addEventListener('click', () => { closeProfilePanel(); profileModal.hidden = false; document.querySelector('#profileModal input')?.focus(); });
        document.getElementById('profileModalClose')?.addEventListener('click', closeModal);
        document.getElementById('profileModalCancel')?.addEventListener('click', closeModal);
        profileModal?.addEventListener('click', event => { if (event.target === profileModal) closeModal(); });
        document.addEventListener('keydown', event => { if (event.key === 'Escape') { closeProfilePanel(); closeModal(); } });
    })();
</script>

<script>
(() => {
    const mockAnswers = document.getElementById('mockAnswers');
    const mockNext = document.getElementById('mockNext');
    const mockRepeat = document.getElementById('mockRepeat');
    const mockResetSuccess = document.getElementById('mockResetSuccess');
    const mockFormPreview = document.getElementById('mockFormPreview');
    const mockScrollSummary = document.getElementById('mockScrollSummary');
    const mockSuccessTitle = document.getElementById('mockSuccessTitle');
    const heroProduct = document.querySelector('.hero-product');
    const heroFollowup = document.querySelector('[data-hero-followup]');
    let mockStep = 0;
    /*
     * Tahap demo: idle (kartu ajakan + contoh masukan), answering (semua disembunyikan agar fokus),
     * submitted (kartu dampak). Kartu & contoh masukan diatur landing-hero-floats.js.
     */
    const setDemoStage = (stage) => { if (heroProduct) heroProduct.dataset.demoStage = stage; };
    const mockSteps = [
        { title: 'Bagaimana pengalaman Anda selama kegiatan?', desc: 'Pilih jawaban yang paling sesuai dengan pengalaman Anda.', options: ['Sangat baik', 'Baik', 'Cukup'] },
        { title: 'Apakah informasi kegiatan mudah dipahami?', desc: 'Masukan Anda membantu kami menyampaikan informasi dengan lebih jelas.', options: ['Sangat mudah', 'Cukup mudah', 'Perlu diperjelas'] },
        { title: 'Apa yang paling perlu ditingkatkan?', desc: 'Pilih hal yang paling relevan menurut pengalaman Anda.', options: ['Informasi', 'Pelaksanaan', 'Fasilitas'] }
    ];
    const renderMockStep = () => {
        const step = mockSteps[mockStep];
        const title = document.getElementById('mockQuestionTitle');
        const desc = document.getElementById('mockQuestionDesc');
        const progress = document.querySelector('.mock-progress span');
        const stepLabel = document.querySelector('.mock-step');
        if (title) title.textContent = step.title;
        if (desc) desc.textContent = step.desc;
        if (progress) progress.style.width = `${((mockStep + 1) / mockSteps.length) * 100}%`;
        if (stepLabel) stepLabel.textContent = `0${mockStep + 1} / 0${mockSteps.length}`;
        if (mockAnswers) mockAnswers.replaceChildren(...step.options.map((value, index) => {
            const button = document.createElement('button'); button.type = 'button'; button.className = `mock-answer${index === 0 ? ' selected' : ''}`; button.dataset.answer = value; button.setAttribute('aria-pressed', String(index === 0));
            const radio = document.createElement('span'); radio.className = 'answer-radio';
            const text = document.createTextNode(` ${value} `);
            const check = document.createElement('span'); check.className = 'answer-check'; check.textContent = '✓';
            check.setAttribute('aria-hidden', 'true');
            button.append(radio, text, check);
            return button;
        }));
        const isFinalStep = mockStep === mockSteps.length - 1;
        if (mockNext) {
            mockNext.replaceChildren(document.createTextNode(isFinalStep ? 'Kirim jawaban' : 'Lanjut'));
            const arrow = document.createElement('span');
            arrow.setAttribute('aria-hidden', 'true');
            arrow.textContent = isFinalStep ? '✓' : '→';
            mockNext.append(' ', arrow);
        }
        if (mockRepeat) mockRepeat.hidden = !isFinalStep;
    };

    const setMockSubmitted = (isSubmitted) => {
        heroProduct?.classList.toggle('is-submitted', isSubmitted);
        if (isSubmitted) setDemoStage('submitted');
        mockFormPreview?.setAttribute('aria-hidden', String(isSubmitted));
        if (mockFormPreview) mockFormPreview.inert = isSubmitted;
        mockScrollSummary?.setAttribute('aria-hidden', String(!isSubmitted));
        if (mockScrollSummary) mockScrollSummary.inert = !isSubmitted;
    };

    const resetMockDemo = () => {
        mockStep = 0;
        renderMockStep();
        setMockSubmitted(false);
        heroProduct?.classList.remove('is-interacted');
        setDemoStage('idle');
        heroFollowup?.setAttribute('aria-hidden', 'true');
        if (heroFollowup) heroFollowup.inert = true;
        document.getElementById('mockQuestionTitle')?.focus({ preventScroll: true });
    };

    mockAnswers?.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;

        const selectedAnswer = event.target.closest('.mock-answer');
        if (!selectedAnswer || !mockAnswers.contains(selectedAnswer)) return;

        heroProduct?.classList.add('is-interacted');
        setDemoStage('answering');
        mockAnswers.querySelectorAll('.mock-answer').forEach(answer => {
            const isSelected = answer === selectedAnswer;
            answer.classList.toggle('selected', isSelected);
            answer.setAttribute('aria-pressed', String(isSelected));
        });
    });

    mockNext?.addEventListener('click', () => {
        if (mockStep === mockSteps.length - 1) {
            setMockSubmitted(true);
            mockSuccessTitle?.focus({ preventScroll: true });
            heroProduct?.dispatchEvent(new CustomEvent('hero-demo:submitted'));
            return;
        }

        mockStep += 1;
        setDemoStage('answering');
        renderMockStep();
    });

    mockRepeat?.addEventListener('click', resetMockDemo);
    mockResetSuccess?.addEventListener('click', resetMockDemo);
    renderMockStep();
    setDemoStage('idle');

    const revealItems = document.querySelectorAll('.reveal-item');
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver(entries => entries.forEach(entry => {
            if (entry.isIntersecting) { entry.target.classList.add('is-visible'); observer.unobserve(entry.target); }
        }), { threshold: 0.12 });
        revealItems.forEach((element, index) => { element.style.transitionDelay = `${Math.min(index % 3, 2) * 70}ms`; observer.observe(element); });
    } else revealItems.forEach(element => element.classList.add('is-visible'));
})();
</script>

</body>
</html>
