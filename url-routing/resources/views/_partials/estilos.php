    <style>
        :root { --fg: #1c1c1e; --muted: #6b6b70; --bg: #fff; --line: #e3e3e6; --accent: #2457c5; --soft: #f5f6f8; }
        @media (prefers-color-scheme: dark) {
            :root { --fg: #ececef; --muted: #9a9aa2; --bg: #141416; --line: #2c2c31; --accent: #8fb0ff; --soft: #1d1d21; }
        }
        * { box-sizing: border-box; }
        body { margin: 0; font: 16px/1.55 system-ui, -apple-system, "Segoe UI", sans-serif; color: var(--fg); background: var(--bg); }
        /* Un enlace dentro de un texto no se distingue solo por el color (WCAG 1.4.1): va subrayado. Los de la barra no. */
        a { color: var(--accent); text-decoration: underline; text-underline-offset: .15em; }
        a:hover { text-decoration-thickness: 2px; }
        header a, .marca, nav.acciones a { text-decoration: none; }
        header a:hover, nav.acciones a:hover { text-decoration: underline; }
        .solo-lector { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }
        header { border-bottom: 1px solid var(--line); background: var(--soft); }
        .barra { max-width: 60rem; margin: 0 auto; padding: .75rem 1rem; display: flex; flex-wrap: wrap; gap: .75rem 1.5rem; align-items: center; }
        .marca { font-weight: 700; color: var(--fg); }
        .barra form { display: flex; gap: .4rem; flex: 1 1 18rem; min-width: 0; }
        .barra input, .barra select, .barra button { font: inherit; padding: .35rem .55rem; border: 1px solid var(--line); border-radius: .4rem; background: var(--bg); color: var(--fg); }
        .barra input { flex: 1; min-width: 0; }
        main { max-width: 60rem; margin: 0 auto; padding: 1.5rem 1rem 3rem; }
        h1 { margin: 0 0 .25rem; font-size: 1.75rem; line-height: 1.2; }
        h2 { margin: 2rem 0 .75rem; font-size: 1.15rem; }
        .sub { color: var(--muted); margin: 0 0 1.25rem; }
        nav.acciones { display: flex; flex-wrap: wrap; gap: .5rem; margin: 0 0 1.5rem; }
        nav.acciones a { padding: .25rem .7rem; border: 1px solid var(--line); border-radius: 999px; font-size: .9rem; }
        nav.acciones a[aria-current] { background: var(--accent); border-color: var(--accent); color: var(--bg); }
        .tabla { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; padding: .45rem .5rem; border-bottom: 1px solid var(--line); vertical-align: top; }
        th { font-size: .85rem; color: var(--muted); font-weight: 600; }
        td.num, th.num { text-align: right; font-variant-numeric: tabular-nums; }
        ul.lista { list-style: none; padding: 0; margin: 0; }
        ul.lista li { padding: .4rem 0; border-bottom: 1px solid var(--line); }
        .meta { color: var(--muted); font-size: .9rem; }
        .vacio { color: var(--muted); font-style: italic; }
        dl.ficha { display: grid; grid-template-columns: max-content 1fr; gap: .35rem 1.25rem; margin: 0; }
        dl.ficha dt { color: var(--muted); }
        dl.ficha dd { margin: 0; min-width: 0; overflow-wrap: anywhere; }
        .aviso { padding: .75rem 1rem; border: 1px solid var(--line); border-radius: .5rem; background: var(--soft); }
        .muestra { display: inline-block; width: 1em; height: 1em; border: 1px solid var(--line); border-radius: .2em; vertical-align: -.15em; }
        textarea, main input { max-width: 100%; box-sizing: border-box; }
        @media (max-width: 30rem) { th, td { padding-left: .25rem; padding-right: .25rem; font-size: .85rem; } }
        ul.arbol, ul.arbol ul { list-style: none; margin: 0; padding-left: 1.25rem; border-left: 1px solid var(--line); }
        ul.arbol { padding-left: 0; border: 0; }
        ul.arbol li { padding: .2rem 0; }
        footer.pie { max-width: 60rem; margin: 0 auto; padding: 0 1rem 2rem; }
    </style>
