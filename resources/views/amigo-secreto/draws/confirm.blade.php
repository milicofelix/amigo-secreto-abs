<dialog id="draw-progress" class="as-draw-dialog" aria-labelledby="draw-progress-title">
    <div class="as-draw-icon" aria-hidden="true">🎲</div>
    <h2 id="draw-progress-title" tabindex="-1">Confirmar sorteio</h2>
    <p id="draw-progress-intro">Só entram no sorteio os participantes elegíveis com presença confirmada.</p>

    <ol id="draw-progress-steps" hidden>
        <li>Conferir participantes elegíveis</li>
        <li>Aplicar as restrições do grupo</li>
        <li>Registrar o sorteio</li>
    </ol>
    <p id="draw-progress-status" class="as-draw-status" role="status"></p>
    <p id="draw-progress-error" class="as-field-error" role="alert" hidden></p>

    <div id="draw-progress-actions" class="as-draw-actions">
        <button id="draw-progress-back" type="button" class="as-button as-button-secondary" autofocus>Voltar</button>
        <button id="draw-progress-start" type="button" class="as-button">Confirmar e sortear</button>
        <button id="draw-progress-reload" type="button" class="as-button" hidden>Atualizar página</button>
    </div>
</dialog>
