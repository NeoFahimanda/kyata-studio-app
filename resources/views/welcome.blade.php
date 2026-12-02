<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#23365c">
    <title>Kyata Art Studio</title>
    <style>
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 32px; display: grid; place-items: center; background: #edf1f8; color: #24334e; font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
        .welcome-card { display: grid; grid-template-columns: 1.08fr .92fr; width: min(1120px, 100%); min-height: 620px; overflow: hidden; background: #fff; border-radius: 28px; box-shadow: 0 24px 70px rgba(30, 48, 82, .14); }
        .welcome-art { position: relative; display: flex; flex-direction: column; justify-content: space-between; min-height: 620px; overflow: hidden; padding: 48px; background: #23365c; color: #fff; }
        .welcome-art::before, .welcome-art::after { position: absolute; content: ""; border: 1px solid rgba(255,255,255,.12); border-radius: 50%; }
        .welcome-art::before { width: 440px; height: 440px; right: -125px; top: 100px; }
        .welcome-art::after { width: 340px; height: 340px; right: -74px; top: 150px; }
        .welcome-logo { position: relative; z-index: 1; width: 220px; height: auto; }
        .artwork { position: relative; z-index: 1; display: grid; place-items: center; min-height: 320px; }
        .artwork-orbit { display: grid; place-items: center; width: 290px; height: 290px; border: 1px solid rgba(255,255,255,.2); border-radius: 50%; background: rgba(255,255,255,.04); }
        .artwork-card { display: grid; place-items: center; width: 190px; height: 225px; transform: rotate(-7deg); border: 8px solid #f6f7f2; border-radius: 18px; background: #d7e8df; box-shadow: 0 22px 40px rgba(0,0,0,.2); }
        .artwork-shape { position: relative; width: 92px; height: 112px; border-radius: 48% 48% 38% 38%; background: #6d91d2; }
        .artwork-shape::before { position: absolute; content: ""; width: 52px; height: 52px; top: -25px; left: 20px; border-radius: 50%; background: #e8b477; }
        .artwork-shape::after { position: absolute; content: ""; width: 14px; height: 14px; top: 16px; left: 27px; border-radius: 50%; background: #23365c; box-shadow: 28px 0 #23365c; }
        .artwork-spark { position: absolute; color: #f0c77e; font-size: 30px; }
        .artwork-spark.one { top: 24px; right: 46px; }
        .artwork-spark.two { bottom: 40px; left: 36px; font-size: 22px; }
        .art-caption { position: relative; z-index: 1; color: #cbd4e4; font-size: 13px; letter-spacing: .04em; }
        .welcome-copy { display: flex; flex-direction: column; justify-content: center; padding: 64px clamp(36px, 6vw, 76px); }
        .eyebrow { margin: 0 0 18px; color: #6286c9; font-size: 12px; font-weight: 700; letter-spacing: .15em; text-transform: uppercase; }
        h1 { max-width: 430px; margin: 0; color: #24334e; font-size: clamp(36px, 5vw, 54px); line-height: 1.08; letter-spacing: -.045em; }
        .welcome-description { max-width: 390px; margin: 22px 0 32px; color: #74829a; font-size: 16px; line-height: 1.75; }
        .welcome-action { display: inline-flex; align-items: center; justify-content: center; width: fit-content; min-height: 52px; padding: 0 24px; border-radius: 12px; background: #5875bc; color: #fff; font-size: 15px; font-weight: 650; text-decoration: none; transition: background .2s, transform .2s; }
        .welcome-action:hover { transform: translateY(-2px); background: #4764a7; }
        .welcome-footnote { margin: 26px 0 0; color: #8692a8; font-size: 13px; }
        @media (max-width: 760px) {
            body { padding: 16px; }
            .welcome-card { grid-template-columns: 1fr; min-height: 0; border-radius: 22px; }
            .welcome-art { min-height: 340px; padding: 28px; }
            .welcome-logo { width: 170px; }
            .artwork { position: absolute; right: 18px; bottom: -44px; min-height: 0; opacity: .8; transform: scale(.68); transform-origin: bottom right; }
            .art-caption { max-width: 170px; }
            .welcome-copy { padding: 40px 30px 44px; }
        }
        @media (max-width: 420px) {
            .artwork { right: -28px; transform: scale(.54); }
            h1 { font-size: 38px; }
        }
    </style>
</head>
<body>
    <main class="welcome-card">
        <section class="welcome-art" aria-label="Kyata Art Studio">
            <img class="welcome-logo" src="{{ asset('images/kyata-logo.png') }}" alt="Kyata Art Studio">
            <div class="artwork" aria-hidden="true">
                <div class="artwork-orbit">
                    <div class="artwork-card"><div class="artwork-shape"></div></div>
                </div>
                <span class="artwork-spark one">✦</span>
                <span class="artwork-spark two">✳</span>
            </div>
            <p class="art-caption">Tempat ide kreatif jadi karya yang nyata.</p>
        </section>
        <section class="welcome-copy">
            <p class="eyebrow">Studio produksi kreatif</p>
            <h1>Semua karya, dalam satu ruang.</h1>
            <p class="welcome-description">Kelola produk, pelanggan, dan pesanan Kyata Art Studio dengan lebih rapi. Mulai dari ide kecil sampai karya siap dibawa pulang.</p>
            <a class="welcome-action" href="{{ route('login') }}">Masuk ke studio <span aria-hidden="true">&nbsp;→</span></a>
            <p class="welcome-footnote">Ruang kerja khusus tim Kyata Art Studio.</p>
        </section>
    </main>
</body>
</html>
