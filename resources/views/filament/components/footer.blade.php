<footer style="
    width: 100%;
    padding: 16px;
    text-align: center;
    font-size: 12px;
    color: #9ca3af;
    line-height: 1.6;
">
    <p>
        &copy; {{ now()->year }} {{ config('app.name') }}
        — Todos los derechos reservados.
    </p>

    <p>
        Versión {{ config('system.version') }}
    </p>
</footer>
