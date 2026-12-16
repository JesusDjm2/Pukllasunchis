<style>
    .pk-adm-table-wrap {
        max-height: 75vh;
        overflow: auto;
        position: relative;
    }
    .pk-adm-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        font-size: .84rem;
        color: var(--al-texto);
        margin-bottom: 0;
    }
    .pk-adm-table thead th {
        position: sticky;
        top: 0;
        z-index: 3;
        background: var(--al-petroleo-2, #253449);
        color: rgba(255, 255, 255, .92);
        font-size: .71rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: .06em;
        padding: .75rem .85rem;
        border-bottom: 2px solid rgba(205, 146, 68, .45);
        white-space: nowrap;
    }
    .pk-adm-table tbody td {
        padding: .75rem .85rem;
        border-bottom: 1px solid var(--al-borde);
        vertical-align: middle;
        background: var(--al-fondo);
        transition: background-color .15s ease;
    }
    .pk-adm-table tbody tr:hover td {
        background: rgba(205, 146, 68, .05);
    }
    .pk-adm-table tbody tr.fila-beca td:first-child {
        box-shadow: inset 4px 0 0 var(--al-ok);
    }
    .pk-av {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 800;
        font-size: .82rem;
        flex: none;
        background: rgba(51, 68, 90, .1);
        color: var(--al-petroleo);
        border: 1px solid rgba(51, 68, 90, .15);
    }
    body.dark-mode .pk-av, body.dim-mode .pk-av {
        background: rgba(205, 146, 68, .16);
        color: var(--al-oro);
        border-color: rgba(205, 146, 68, .3);
    }
    .pk-post-nombre {
        font-weight: 800;
        font-size: .88rem;
        color: var(--al-texto);
        letter-spacing: -.01em;
    }
    .pk-meta-grid {
        display: flex;
        flex-wrap: wrap;
        gap: .25rem .9rem;
        margin-top: .25rem;
        font-size: .77rem;
        color: var(--al-suave);
    }
    .pk-meta-grid span {
        display: inline-flex;
        align-items: center;
        gap: .3rem;
    }
    .pk-meta-grid i {
        opacity: .75;
        font-size: .72rem;
    }
    .pk-doc-grid {
        display: flex;
        flex-wrap: wrap;
        gap: .3rem;
        max-width: 240px;
    }
    .pk-doc-chip {
        display: inline-flex;
        align-items: center;
        gap: .28rem;
        font-size: .73rem;
        font-weight: 700;
        padding: .22rem .52rem;
        border-radius: 7px;
        text-decoration: none !important;
        line-height: 1.2;
        transition: transform .12s ease, opacity .12s ease;
    }
    .pk-doc-chip.is-ok {
        background: var(--al-ok-f);
        color: var(--al-ok) !important;
        border: 1px solid rgba(14, 148, 103, .22);
    }
    .pk-doc-chip.is-ok:hover {
        transform: translateY(-1px);
        opacity: .9;
    }
    .pk-doc-chip.is-miss {
        background: var(--al-mal-f);
        color: var(--al-mal);
        border: 1px solid rgba(192, 57, 43, .18);
        opacity: .82;
    }
    .pk-verif-box {
        display: flex;
        flex-direction: column;
        gap: .35rem;
        align-items: flex-start;
        min-width: 132px;
    }
    .pk-verif-item {
        display: inline-flex;
        align-items: center;
        gap: .45rem;
        font-size: .76rem;
        font-weight: 600;
        color: var(--al-texto);
        cursor: pointer;
        margin: 0;
    }
    .pk-verif-item input[type="checkbox"] {
        width: 16px;
        height: 16px;
        margin: 0;
        position: static;
        cursor: pointer;
        accent-color: var(--al-ok);
    }
    .pk-act-wrap {
        display: flex;
        flex-direction: column;
        gap: .35rem;
        min-width: 122px;
    }
    .pk-act-icons {
        display: flex;
        gap: .3rem;
    }
    .pk-act-btn {
        flex: 1;
        height: 30px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        border-radius: 8px;
        border: 1px solid var(--al-borde);
        background: var(--al-fondo-2);
        color: var(--al-texto);
        font-size: .78rem;
        text-decoration: none !important;
        cursor: pointer;
        transition: all .14s ease;
    }
    .pk-act-btn:hover {
        border-color: var(--al-oro);
        color: var(--al-oro-2);
        transform: translateY(-1px);
    }
    .pk-act-btn.is-obs-activa {
        background: var(--al-mal-f);
        border-color: rgba(192, 57, 43, .35);
        color: var(--al-mal);
    }
    .pk-pill-tag {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        font-size: .68rem;
        font-weight: 700;
        padding: .15rem .48rem;
        border-radius: 999px;
        vertical-align: middle;
    }
    .pk-pill-tag.is-ok { background: var(--al-ok-f); color: var(--al-ok); }
    .pk-pill-tag.is-warn { background: var(--al-warn-f); color: var(--al-warn); }
    .pk-pill-tag.is-mal { background: var(--al-mal-f); color: var(--al-mal); }
    .pk-pill-tag.is-info { background: var(--al-info-f); color: var(--al-info); }
</style>
