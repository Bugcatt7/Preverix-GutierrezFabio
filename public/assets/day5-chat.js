(() => {
    const form = document.getElementById('d5-chat-form');
    const log = document.getElementById('d5-chat-log');
    const input = document.getElementById('d5-chat-message');
    const status = document.getElementById('d5-chat-status');
    const resetButton = document.getElementById('d5-agent-reset');
    if (!form || !log || !input || !status || !resetButton) return;

    const token = form.querySelector('input[name="csrf_token"]')?.value || '';
    const endpoint = 'api/estratega.php';

    function addGreeting() {
        const article = document.createElement('article');
        article.className = 'd5-chat-message d5-chat-assistant';
        const heading = document.createElement('strong');
        heading.textContent = 'Estratega PREVERIX';
        const text = document.createElement('p');
        text.textContent = 'Hola. Puedo ayudarte a revisar la matriz, explicar los vacíos o preparar una propuesta R01 con la evidencia disponible.';
        article.append(heading, text);
        log.replaceChildren(article);
    }

    function addPlan(message, plan) {
        const details = document.createElement('details');
        details.className = 'd5-chat-plan';
        const summary = document.createElement('summary');
        summary.textContent = 'Ver propuesta R01 validada';
        const pre = document.createElement('pre');
        pre.textContent = JSON.stringify(plan, null, 2);
        const button = document.createElement('button');
        button.className = 'secondary d5-chat-use-plan';
        button.type = 'button';
        button.textContent = 'Enviar a Auditoría para validar';
        button.addEventListener('click', async () => {
            button.disabled = true;
            status.textContent = 'Preparando la propuesta para Auditoría Día 5…';
            try {
                await request('stage_plan', { plan });
                window.location.assign('auditoria.php#d5-plan-validator');
            } catch (error) {
                status.textContent = error.message || 'No se pudo transferir la propuesta.';
                button.disabled = false;
            }
        });
        details.append(summary, pre, button);
        message.append(details);
    }

    function addMessage(turn) {
        const isUser = turn.role === 'user';
        const article = document.createElement('article');
        article.className = `d5-chat-message ${isUser ? 'd5-chat-user' : 'd5-chat-assistant'}`;
        const heading = document.createElement('strong');
        heading.textContent = isUser ? 'Tú' : 'Estratega PREVERIX';
        const text = document.createElement('p');
        text.textContent = String(turn.text || '');
        article.append(heading, text);
        if (!isUser && turn.propuesta_plan) addPlan(article, turn.propuesta_plan);
        log.append(article);
        log.scrollTop = log.scrollHeight;
        return article;
    }

    async function request(action, extra = {}) {
        const response = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': token },
            body: JSON.stringify({ action, ...extra }),
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(payload.error || 'No se pudo completar la solicitud.');
        return payload;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (!message || form.dataset.busy === 'true') return;
        form.dataset.busy = 'true';
        form.setAttribute('aria-busy', 'true');
        const submit = form.querySelector('button[type="submit"]');
        if (submit) submit.disabled = true;
        addMessage({ role: 'user', text: message });
        input.value = '';
        status.textContent = 'El estratega está revisando el contexto…';
        try {
            const result = await request('chat', { message });
            addMessage({ role: 'model', text: result.respuesta, propuesta_plan: result.propuesta_plan });
            status.textContent = 'Respuesta generada. Revísala antes de usarla.';
        } catch (error) {
            addMessage({ role: 'model', text: error.message || 'No se pudo completar la solicitud.' });
            status.textContent = 'No se pudo obtener una respuesta.';
        } finally {
            delete form.dataset.busy;
            form.removeAttribute('aria-busy');
            if (submit) submit.disabled = false;
            input.focus();
        }
    });

    resetButton.addEventListener('click', async () => {
        resetButton.disabled = true;
        status.textContent = 'Iniciando conversación nueva…';
        try {
            await request('reset');
            addGreeting();
            status.textContent = 'Conversación reiniciada.';
            input.focus();
        } catch (error) {
            status.textContent = error.message || 'No se pudo reiniciar el chat.';
        } finally {
            resetButton.disabled = false;
        }
    });

    fetch(`${endpoint}?action=history`, { credentials: 'same-origin', cache: 'no-store' })
        .then((response) => response.ok ? response.json() : Promise.reject())
        .then((payload) => {
            if (!Array.isArray(payload.history) || payload.history.length === 0) return;
            log.replaceChildren();
            payload.history.forEach(addMessage);
        })
        .catch(() => {});
})();
