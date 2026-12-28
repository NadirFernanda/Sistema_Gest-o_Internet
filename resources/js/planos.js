// JS extracted from planos.blade.php — runs in browser when bundled by Vite

// Ensure we have a CSRF token available for any injected forms (fallbacks)
const __csrfMeta = (typeof document !== 'undefined') ? document.querySelector('meta[name="csrf-token"]') : null;
const csrfToken = __csrfMeta ? __csrfMeta.getAttribute('content') : (function(){
    try{
        const holder = document.getElementById('pageCsrfHolder');
        if(holder){ const inp = holder.querySelector('input[name="_token"]'); if(inp) return inp.value; }
    }catch(_){ }
    return '';
})();

            const form = document.getElementById('formPlano');
            if(form){
                form.addEventListener('submit', function(){
                    const raw = unformat(display.value);
                    const n = parseFloat(raw);
                    if(!isNaN(n)) hidden.value = n.toFixed(2);
                });
            }

    // Templates loader and modal (depends on window.planosConfig)
    (function(){
        if(typeof window.planosConfig === 'undefined') window.planosConfig = {};
        // correct default URL: route is '/plan-templates-list-json' (see routes/web.php)
        const planTemplatesListUrl = window.planosConfig.planTemplatesList || '/plan-templates-list-json';
        const planTemplatesBase = window.planosConfig.planTemplatesBase || '/plan-templates';

        const tplSelect = document.getElementById('templateSelector');
        const refreshBtn = document.getElementById('refreshTemplatesBtn');
        if(!tplSelect) return;

        window.loadTemplates = function(){
            fetch(planTemplatesListUrl)
                .then(r => r.json())
                .then(list => {
                    if(window._choicesMap && window._choicesMap['templateSelector']){
                        const choices = list.map(t => ({ value: t.id, label: t.name + (t.preco ? ' — Kz ' + Number(t.preco).toLocaleString('pt-AO', {minimumFractionDigits:2}) : '') }));
                        window._choicesMap['templateSelector'].setChoices(choices, 'value', 'label', true);
                    } else {
                        tplSelect.querySelectorAll('option:not([value=""])').forEach(o => o.remove());
                        list.forEach(t => {
                            const opt = document.createElement('option');
                            opt.value = t.id;
                            opt.textContent = t.name + (t.preco ? ' — Kz ' + Number(t.preco).toLocaleString('pt-AO',{minimumFractionDigits:2, maximumFractionDigits:2}) : '');
                            tplSelect.appendChild(opt);
                        });
                    }
                }).catch(()=>{});
        };

        tplSelect.addEventListener('change', function(){
            const id = this.value;
            if(!id) return;
            fetch(`${planTemplatesBase}/${id}/json`)
                .then(r => r.json())
                .then(t => {
                    if(t.name) document.getElementById('nomePlano').value = t.name;
                    if(t.description) document.getElementById('descricaoPlano').value = t.description;
                    if(t.preco){
                        document.getElementById('precoPlano').value = Number(t.preco).toFixed(2);
                        const dp = document.getElementById('precoPlanoDisplay');
                        if(dp) dp.value = 'Kz ' + Number(t.preco).toLocaleString('pt-AO', {minimumFractionDigits:2, maximumFractionDigits:2});
                    }
                    if(t.ciclo) document.getElementById('cicloPlano').value = t.ciclo;
                    if(t.estado) document.getElementById('estadoPlano').value = t.estado;
                }).catch(()=>{});
        });

        function callLoadTemplates(){ if(typeof window.loadTemplates === 'function'){ try{ window.loadTemplates(); }catch(_){} } }
        if(refreshBtn) refreshBtn.addEventListener('click', callLoadTemplates);
        callLoadTemplates();

        // Modal management
        (function(){
            const modalHtml = `
            <div id="templatesModal">
                <div class="modal">
                    <div class="modal-header" style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                        <h3 style="margin:0">Planos</h3>
                    </div>
                    <div class="controls">
                        <button id="newTemplateBtn" class="ctrl-btn positive">Novo Plano</button>
                        <button id="reloadTemplatesBtn" class="ctrl-btn ghost">Recarregar</button>
                        <button id="closeTemplatesModalBottom" class="ctrl-btn ghost">Fechar</button>
                    </div>
                    <div id="templatesListContainer"><em>Carregando...</em></div>
                    <div id="templateFormContainer" style="margin-top:12px; display:none;"></div>
                </div>
            </div>`;

            document.body.insertAdjacentHTML('beforeend', modalHtml);
            const modal = document.getElementById('templatesModal');
            const listContainer = document.getElementById('templatesListContainer');
            const formContainer = document.getElementById('templateFormContainer');
            const meta = document.querySelector('meta[name="csrf-token"]');
            const csrf = meta ? meta.getAttribute('content') : '';

            function _parseJsonSafe(text){ try{ return JSON.parse(text); }catch(_){ return null; } }
            function _showApiFeedback(obj, successFallback){
                if(!obj) { if(successFallback) alert(successFallback); else showNoPermModal('Resposta inesperada.'); return; }
                if(typeof obj === 'object'){
                    if(obj.success === true || obj.success === 'true'){
                        alert(obj.message || successFallback || 'Operação realizada com sucesso.');
                        return;
                    }
                    if(obj.success === false || obj.error || obj.message){
                        alert(obj.message || obj.error || JSON.stringify(obj));
                        return;
                    }
                    // fallback: show message if present
                    if(obj.message) { alert(obj.message); return; }
                    alert(JSON.stringify(obj));
                    return;
                }
                if(typeof obj === 'string') { alert(obj); return; }
                showNoPermModal(successFallback || 'Erro desconhecido');
            }

            function fetchJson(url, opts){
                opts = opts || {};
                opts.headers = Object.assign({ 'X-Requested-With':'XMLHttpRequest', 'X-CSRF-TOKEN': csrf }, opts.headers || {});
                return fetch(url, opts).then(r => r.json());
            }

            function loadList(){
                listContainer.innerHTML = '<em>Carregando...</em>';
                fetch(planTemplatesListUrl)
                    .then(r => r.json())
                    .then(list => renderList(list))
                    .catch(()=>{ listContainer.innerHTML = '<div>Erro ao carregar.</div>'; });
            }

            function renderList(list){
                if(!list.length){ listContainer.innerHTML = '<div class="muted" style="padding:8px 0">Nenhum modelo cadastrado.</div>'; return; }
                let html = '<div class="templates-table-wrapper"><table><thead><tr><th>Nome</th><th>Preço</th><th> Clico</th><th>Tipo</th><th>Estado</th><th style="text-align:center; width:120px">Clientes</th><th style="width:170px"></th></tr></thead><tbody>';
                                list.forEach(t => {
                                        html += `<tr data-id="${t.id}">` +
                                                        `<td>${escapeHtml(t.name)}</td>` +
                                                        `<td>${t.preco?('Kz '+Number(t.preco).toLocaleString('pt-AO',{minimumFractionDigits:2})):''}</td>` +
                                                        `<td>${t.ciclo||''}</td>` +
                                                        `<td>${t.tipo||''}</td>` +
                                                        `<td>${t.estado||''}</td>` +
                                                        `<td style="text-align:center">${(t.template_active_clients_count !== undefined && t.template_active_clients_count !== null) ? (Number(t.template_active_clients_count) === 1 ? '1 Cliente' : (escapeHtml(String(t.template_active_clients_count)) + ' Clientes')) : ''}</td>` +
                                                        `<td style="text-align:right">` +
                                                            `<div class="template-actions">` +
                                                                `<button class="editBtn btn-icon btn-warning" data-id="${t.id}" title="Editar" aria-label="Editar Plano">` +
                                                                    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>` +
                                                                `</button>` +
                                                                `<button class="delBtn btn-icon btn-danger" data-id="${t.id}" title="Apagar" aria-label="Apagar Plano">` +
                                                                    `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>` +
                                                                `</button>` +
                                                            `</div>` +
                                                        `</td>` +
                                                    `</tr>`;
                                });
                html += '</tbody></table></div>';
                listContainer.innerHTML = html;
                listContainer.querySelectorAll('.editBtn').forEach(b => b.addEventListener('click', function(e){
                    const id = (e.currentTarget && e.currentTarget.getAttribute) ? e.currentTarget.getAttribute('data-id') : (e.target && e.target.getAttribute ? e.target.getAttribute('data-id') : null);
                    if(id) showEditForm(id);
                }));
                listContainer.querySelectorAll('.delBtn').forEach(b => b.addEventListener('click', function(e){
                    const id = (e.currentTarget && e.currentTarget.getAttribute) ? e.currentTarget.getAttribute('data-id') : (e.target && e.target.getAttribute ? e.target.getAttribute('data-id') : null);
                    if(id) deleteTemplate(id);
                }));
            }

            function showCreateForm(){
                formContainer.style.display = 'block';
                formContainer.innerHTML = formHtml();
                bindForm();
                setTimeout(() => {
                    const first = formContainer.querySelector('input[name="name"]');
                    try{ if(first){ first.focus({preventScroll:false}); first.scrollIntoView({behavior:'smooth', block:'center'}); } if(modal){ modal.querySelector('.modal').scrollTop = Math.max(0, formContainer.offsetTop - 40); } }catch(_){ }
                }, 120);
            }

            function showEditForm(id){
                formContainer.style.display = 'block';
                formContainer.innerHTML = '<div>Carregando...</div>';
                fetch(`${planTemplatesBase}/${id}/json`).then(r => r.json()).then(t => {
                    formContainer.innerHTML = formHtml(t);
                    bindForm(id);
                    setTimeout(() => { const first = formContainer.querySelector('input[name="name"]'); try{ if(first){ first.focus({preventScroll:false}); first.scrollIntoView({behavior:'smooth', block:'center'}); } if(modal){ modal.querySelector('.modal').scrollTop = Math.max(0, formContainer.offsetTop - 40); } }catch(_){ } }, 120);
                }).catch(()=>{ formContainer.innerHTML = '<div>Erro ao carregar modelo.</div>'; });
            }

            function formHtml(data){
                data = data || {name:'', description:'', preco:'', ciclo:'', estado:'', tipo:''};
                return `
                    <form id="templateAjaxForm">
                        <div style="display:flex; gap:8px;">
                            <input name="name" placeholder="Nome" required value="${escapeAttr(data.name)}" style="flex:1;padding:8px;border:1px solid #ccc;border-radius:6px;" />
                            <input name="preco" placeholder="Preço" value="${escapeAttr(data.preco||'')}" style="width:140px;padding:8px;border:1px solid #ccc;border-radius:6px;" />
                        </div>
                        <div style="margin-top:8px;"><input name="ciclo" placeholder="Ciclo (dias)" value="${escapeAttr(data.ciclo||'')}" style="width:160px;padding:8px;border:1px solid #ccc;border-radius:6px;" /></div>
                        <div style="margin-top:8px;">
                            <select name="tipo" style="padding:8px;border:1px solid #ccc;border-radius:6px;width:100%;">
                                <option value="">Escolha o tipo</option>
                                <option value="familiar" ${data.tipo == 'familiar' ? 'selected' : ''}>Familiar</option>
                                <option value="institucional" ${data.tipo == 'institucional' ? 'selected' : ''}>Institucional</option>
                                <option value="empresarial" ${data.tipo == 'empresarial' ? 'selected' : ''}>Empresarial</option>
                                <option value="site" ${data.tipo == 'site' ? 'selected' : ''}>Site</option>
                            </select>
                        </div>
                        <div style="margin-top:8px;">
                            <select name="estado" style="padding:8px;border:1px solid #ccc;border-radius:6px;width:100%;">
                                <option value="">Escolha o estado</option>
                                <option value="Ativo" ${data.estado == 'Ativo' ? 'selected' : ''}>Ativo</option>
                                <option value="Em aviso" ${data.estado == 'Em aviso' ? 'selected' : ''}>Em aviso</option>
                                <option value="Suspenso" ${data.estado == 'Suspenso' ? 'selected' : ''}>Suspenso</option>
                                <option value="Cancelado" ${data.estado == 'Cancelado' ? 'selected' : ''}>Cancelado</option>
                                <option value="Site" ${data.estado == 'Site' ? 'selected' : ''}>Site</option>
                                <option value="Agente Autorizado" ${data.estado == 'Agente Autorizado' ? 'selected' : ''}>Agente Autorizado</option>
                            </select>
                        </div>
                        <div style="margin-top:8px;"><textarea name="description" placeholder="Descrição" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:6px;">${escapeAttr(data.description||'')}</textarea></div>
                        <div style="margin-top:8px; display:flex; gap:8px; justify-content:flex-end;">
                            <button type="button" id="cancelTemplateForm" class="small-btn btn btn-secondary">Cancelar</button>
                            <button type="submit" class="small-btn btn btn-primary">Salvar</button>
                        </div>
                    </form>`;
            }

            function showNoPermModal(msg){
                try{
                    const modal = document.getElementById('noPermModal');
                    if(!modal) { alert(msg || 'Você não tem permissão.'); return; }
                    const body = document.getElementById('noPermBody');
                    if(body && msg) body.textContent = msg;
                    const mailLink = document.getElementById('noPermMailLink');
                    if(mailLink && window.planosConfig && window.planosConfig.adminContactEmail){ mailLink.href = 'mailto:' + window.planosConfig.adminContactEmail; mailLink.textContent = window.planosConfig.adminContactEmail; }
                    modal.style.display = 'flex';
                    const closeBtn = document.getElementById('noPermClose');
                    const okBtn = document.getElementById('noPermOk');
                    function hide(){ modal.style.display = 'none'; }
                    if(closeBtn) closeBtn.onclick = hide;
                    if(okBtn) okBtn.onclick = hide;
                    modal.addEventListener('click', function(ev){ if(ev.target === modal) hide(); });
                }catch(_){ try{ alert(msg || 'Você não tem permissão para executar esta ação. Contacte o administrador.'); }catch(_){} }
            }

            function bindForm(id){
                const form = document.getElementById('templateAjaxForm');
                document.getElementById('cancelTemplateForm').addEventListener('click', ()=>{ formContainer.style.display='none'; });
                form.addEventListener('submit', function(e){
                    e.preventDefault();
                    const fd = new FormData(form);
                    const url = id?`${planTemplatesBase}/${id}`:`${planTemplatesBase}`;
                    const method = id?'PUT':'POST';
                    fetch(url, { method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'X-HTTP-Method-Override': method }, body: fd })
                        .then(r => r.text().then(txt => ({ ok: r.ok, status: r.status, text: txt, ct: (r.headers.get ? r.headers.get('content-type') : '') })))
                        .then(res => {
                            if (res.ok) {
                                const ct = (res.ct || '').toLowerCase();
                                const obj = (ct.indexOf('application/json') !== -1) ? _parseJsonSafe(res.text) : null;
                                _showApiFeedback(obj, 'Modelo salvo com sucesso.');
                                loadList(); if(typeof window.loadTemplates === 'function') try{ window.loadTemplates(); }catch(_){}; formContainer.style.display='none';
                                return;
                            }
                            const ct = (res.ct || '').toLowerCase();
                            if (ct.indexOf('application/json') !== -1) {
                                const obj = _parseJsonSafe(res.text);
                                if(obj) _showApiFeedback(obj, 'Erro ao salvar. Contacte o administrador.');
                                else showNoPermModal('Erro ao salvar. Contacte o administrador.');
                            } else {
                                showNoPermModal('Erro ao salvar. Contacte o administrador.');
                            }
                        })
                        .catch((err)=> {
                            try{ console.error(err); }catch(_){ }
                        });
                });
            }

            function deleteTemplate(id){
                if(!confirm('Confirma apagar este modelo?')) return;
                fetch(`${planTemplatesBase}/${id}`, { method:'POST', headers:{ 'X-CSRF-TOKEN': csrf, 'X-HTTP-Method-Override':'DELETE' } })
                    .then(res => r.text().then(txt => ({ ok: r.ok, text: txt, ct: (r.headers.get ? r.headers.get('content-type') : '') })))
                    .then(res => {
                        if (res.ok) {
                            const obj = (res.ct || '').toLowerCase().indexOf('application/json') !== -1 ? _parseJsonSafe(res.text) : null;
                            _showApiFeedback(obj, 'Modelo apagado com sucesso.');
                            loadList(); if(typeof window.loadTemplates === 'function') try{ window.loadTemplates(); }catch(_){}; 
                            return;
                        }
                        const ct = (res.ct || '').toLowerCase();
                        if (ct.indexOf('application/json') !== -1) {
                            const obj = _parseJsonSafe(res.text);
                            if(obj) _showApiFeedback(obj, 'Erro ao apagar. Contacte o administrador.');
                            else showNoPermModal('Erro ao apagar. Contacte o administrador.');
                        } else { showNoPermModal('Erro ao apagar. Contacte o administrador.'); }
                    })
                    .catch((err)=> { try{ console.error(err); }catch(_){} });
            }

            function bindForm(id){
                const form = document.getElementById('templateAjaxForm');
                document.getElementById('cancelTemplateForm').addEventListener('click', ()=>{ formContainer.style.display='none'; });
                form.addEventListener('submit', function(e){
                    e.preventDefault();
                    const fd = new FormData(form);
                    const url = id?`${planTemplatesBase}/${id}`:`${planTemplatesBase}`;
                    const method = id?'PUT':'POST';
                    fetch(url, { method: 'POST', headers: {'X-CSRF-TOKEN': csrf, 'X-HTTP-Method-Override': method }, body: fd })
                        .then(res => {
                            if (res.ok) return res.text();
                            return res.text().then(t => { throw new Error(t || 'Erro'); });
                        })
                        .then((txt) =>{
                            const obj = _parseJsonSafe(txt);
                            _showApiFeedback(obj, 'Modelo salvo com sucesso.');
                            loadList(); if(typeof window.loadTemplates === 'function') try{ window.loadTemplates(); }catch(_){}; formContainer.style.display='none';
                        })
                        .catch((err)=> {
                            try{
                                console.error(err);
                                const msg = (err && err.message) ? String(err.message) : '';
                                if(msg.trim().startsWith('<') || msg.trim().toLowerCase().indexOf('<!doctype') === 0){
                                    showNoPermModal('Erro ao salvar. Contacte o administrador.');
                                } else {
                                    const parsed = _parseJsonSafe(msg);
                                    if(parsed) _showApiFeedback(parsed, 'Erro ao salvar.');
                                    else alert('Erro ao salvar: ' + (msg || 'Erro desconhecido'));
                                }
                            }catch(_){ }
                        });
                });
            }

            function deleteTemplate(id){
                if(!confirm('Confirma apagar este modelo?')) return;
                fetch(`${planTemplatesBase}/${id}`, { method:'POST', headers:{ 'X-CSRF-TOKEN': csrf, 'X-HTTP-Method-Override':'DELETE' } })
                    .then(r => {
                        if (r.ok) return r.text();
                        return r.text().then(t => { throw new Error(t || 'Erro'); });
                    })
                    .then((txt)=>{
                        const obj = _parseJsonSafe(txt);
                        _showApiFeedback(obj, 'Modelo apagado com sucesso.');
                        loadList(); if(typeof window.loadTemplates === 'function') try{ window.loadTemplates(); }catch(_){}; 
                    })
                    .catch((err)=> { try{ console.error(err); const msg = (err && err.message) ? String(err.message) : ''; if(msg.trim().startsWith('<') || msg.trim().toLowerCase().indexOf('<!doctype') === 0){ showNoPermModal('Erro ao apagar. Contacte o administrador.'); } else { const parsed = _parseJsonSafe(msg); if(parsed) _showApiFeedback(parsed, 'Erro ao apagar.'); else alert('Erro ao apagar: ' + (msg || 'Erro desconhecido')); } }catch(_){} });
            }

            function escapeHtml(s){ if(!s) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;'); }
            function escapeAttr(s){ if(!s) return ''; return String(s).replace(/"/g,'&quot;'); }

            const manageBtn = document.getElementById('manageTemplatesBtn');
            if(manageBtn){ manageBtn.addEventListener('click', function(e){ e.preventDefault(); if(modal) modal.style.display = 'flex'; loadList(); }); }
            const refreshBtnEl = document.getElementById('refreshTemplatesBtn');
            if(refreshBtnEl) refreshBtnEl.addEventListener('click', loadTemplates);
                if(modal){
                const reloadBtn = modal.querySelector('#reloadTemplatesBtn'); if(reloadBtn) reloadBtn.addEventListener('click', loadList);
                const newBtn = modal.querySelector('#newTemplateBtn'); if(newBtn) newBtn.addEventListener('click', showCreateForm);
                const closeBottom = modal.querySelector('#closeTemplatesModalBottom'); if(closeBottom) closeBottom.addEventListener('click', function(){ modal.style.display = 'none'; });
            }

            // backdrop / close handlers
            if(modal){
                modal.addEventListener('click', function(e){
                        if(e.target && e.target.id === 'templatesModal') return (modal.style.display = 'none');
                        if(e.target && (e.target.id === 'closeTemplatesModal' || e.target.id === 'closeTemplatesModalBottom')) return (modal.style.display = 'none');
                    const newBtn = e.target.closest && e.target.closest('#newTemplateBtn'); if(newBtn) return showCreateForm();
                    const reloadBtn = e.target.closest && e.target.closest('#reloadTemplatesBtn'); if(reloadBtn) return loadList();
                });
                document.addEventListener('keydown', function(e){ if(e.key === 'Escape' && modal && modal.style.display === 'flex') modal.style.display = 'none'; });
            }
        })();
    })();

    // Carregamento + filtragem de planos — mesmo padrão do alertas
    (function(){
        const input  = document.getElementById('buscaPlanos');
        const lista  = document.getElementById('planosLista');
        if(!input || !lista) return;

        const __apiTokenMeta = document.querySelector('meta[name="api-token"]');
        const __apiToken = __apiTokenMeta ? __apiTokenMeta.getAttribute('content') : '';
        const headers = { 'X-Requested-With':'XMLHttpRequest', 'X-API-TOKEN': __apiToken };

        // Dados carregados por páginas
        let _planosData = [];
        let _page = 1;
        let _hasMore = true;
        const _pageSize = 200;
        let _requestVersion = 0;

        function normalizedState(value){
            const state = String(value || '').trim().toLocaleLowerCase('pt');
            return state === 'activo' ? 'ativo' : state;
        }

        // Aplica todos os filtros localmente e renderiza — igual ao applyFiltersAndRender() do alertas
        function applyFiltersAndRender(){
            const busca      = (input.value || '').toLowerCase().trim();
            const estado     = (document.getElementById('filtroEstado')?.value     || '');
            const tipo       = (document.getElementById('filtroTipo')?.value       || '');
            const vencimento = (document.getElementById('filtroVencimento')?.value || '');
            const dias       = parseInt(document.getElementById('filtroDias')?.value || '5') || 5;
            const templateId = _activeTemplateId;

            let plans = _planosData.filter(function(p){
                // busca textual
                if(busca){
                    const nome     = (p.nome || '').toLowerCase();
                    const cliente  = (p.cliente && (p.cliente.nome || p.cliente.name) ? String(p.cliente.nome || p.cliente.name) : '').toLowerCase();
                    const descr    = (p.descricao || p.description || '').toLowerCase();
                    if(!nome.includes(busca) && !cliente.includes(busca) && !descr.includes(busca)) return false;
                }
                // estado
                if(estado && normalizedState(p.estado) !== normalizedState(estado)) return false;
                // tipo
                if(tipo && (p.tipo || '') !== tipo) return false;
                // template
                if(templateId && String(p.template_id) !== String(templateId)) return false;
                // vencimento
                if(vencimento){
                    const dr = (p.diasRestantes !== undefined && p.diasRestantes !== null) ? Number(p.diasRestantes) : null;
                    if(vencimento === 'vencido'  && (dr === null || dr >= 0)) return false;
                    if(vencimento === 'hoje'     && (dr === null || dr !== 0)) return false;
                    if(vencimento === 'avencer'  && (dr === null || dr < 0 || dr > dias)) return false;
                    if(vencimento === 'vigente'  && (dr === null || dr <= 0)) return false;
                }
                return true;
            });

            // ordenação: cliente A–Z por defeito
            try{
                plans.sort(function(a,b){
                    const na = (a.cliente&&(a.cliente.nome||a.cliente.name)?String(a.cliente.nome||a.cliente.name):'').normalize('NFD').toLowerCase();
                    const nb = (b.cliente&&(b.cliente.nome||b.cliente.name)?String(b.cliente.nome||b.cliente.name):'').normalize('NFD').toLowerCase();
                    return na.localeCompare(nb,'pt',{sensitivity:'base'});
                });
            }catch(_){}

            renderPlans(plans);
        }

        function renderPlans(plans){
            if(!Array.isArray(plans) || !plans.length){
                const filtered = input.value || document.getElementById('filtroEstado')?.value ||
                    document.getElementById('filtroTipo')?.value || document.getElementById('filtroVencimento')?.value || _activeTemplateId;
                const message = filtered ? 'Nenhum plano corresponde aos filtros escolhidos.' : 'Nenhum plano encontrado.';
                const createLink = filtered ? '' : `<a href="${window.planosConfig.planosCreateRoute||'/planos/create'}" class="btn btn-cta">Cadastrar Primeiro Plano</a>`;
                lista.innerHTML = `<div style="padding:24px;text-align:center;color:#666"><p style="margin:0 0 8px 0">${message}</p>${createLink}</div>` + renderLoadMore();
                return;
            }
            function esc(s){ if(s === null || s === undefined) return ''; return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#039;'); }
            let html = '<div class="plan-grid">';
            plans.forEach(p => {
                const cliente = p.cliente && (p.cliente.nome || p.cliente.name) ? (p.cliente.nome || p.cliente.name) : '-';
                const preco = p.preco ? ('Kz ' + Number(p.preco).toLocaleString('pt-AO', {minimumFractionDigits:2, maximumFractionDigits:2})) : '';
                const estado = normalizedState(p.estado);
                const estadoClass = estado === 'ativo' ? 'ativo' : (estado === 'em aviso' ? 'aviso' : (estado === 'suspenso' ? 'suspenso' : 'default'));

                // days remaining (diasRestantes) provided by server; render a small badge
                const dias = (p.diasRestantes !== undefined && p.diasRestantes !== null) ? Number(p.diasRestantes) : null;
                let vencHtml = '';
                try {
                    if (dias !== null) {
                        if (dias > 1) vencHtml = `<div class="plan-remaining"><span class="badge">${esc(dias)} dias para vencer</span></div>`;
                        else if (dias === 1) vencHtml = `<div class="plan-remaining"><span class="badge">1 dia para vencer</span></div>`;
                        else if (dias === 0) vencHtml = `<div class="plan-remaining"><span class="badge">Vence hoje</span></div>`;
                        else vencHtml = `<div class="plan-remaining"><span class="badge badge-danger">Renovação vencida há ${esc(Math.abs(dias))} dia(s)</span></div>`;
                    }
                } catch (_){ vencHtml = ''; }

                // decide a classe de status para o card com base em dias restantes
                // NOTE: preferimos usar `diasRestantes` como fonte da verdade — alguns planos
                // não têm `estado` consistente na API, o que fazia alguns cards não receberem
                // a cor correta mesmo tendo X dias restantes.
                let statusClass = '';
                try {
                    if (estado === 'cancelado') {
                        statusClass = 'status-archived';
                    } else if (estado === 'suspenso') {
                        statusClass = 'status-red';
                    } else if (dias !== null && dias < 0) {
                        statusClass = 'status-expired';
                    } else if (estado === 'em aviso' || (dias !== null && dias <= 5)) {
                        statusClass = 'status-yellow';
                    } else if (estado === 'ativo' || (dias !== null && dias > 5)) {
                        statusClass = 'status-green';
                    }
                } catch (_) { statusClass = ''; }

                const estadoDivergente = estado === 'ativo' && dias !== null && dias < 0;
                html += `
                        <article class="plan-card ${statusClass}" data-id="${p.id}">
                            <div class="plan-title">${esc(p.nome||p.name||'')}</div>
                            <span class="plan-state plan-state--${estadoClass}">Estado registado: ${esc(p.estado || 'Sem estado')}</span>
                            <div class="plan-client" style="font-size:0.95rem;color:#333;margin-top:6px;font-weight:600">${esc(cliente)}</div>
                            <div class="plan-meta">
                                <span class="plan-price">${esc(preco)}</span>
                                <span class="plan-cycle">${esc((p.ciclo !== undefined && p.ciclo !== null && p.ciclo !== '') ? p.ciclo : (p.template && (p.template.ciclo !== undefined && p.template.ciclo !== null && p.template.ciclo !== '') ? p.template.ciclo : ''))}</span>
                            </div>
                            ${vencHtml}
                            ${estadoDivergente ? '<div class="plan-state-warning">Estado ativo com renovação vencida. Confirme o pagamento e o estado no MikroTik.</div>' : ''}
                            <div class="muted" style="color:#444">${esc(p.description || p.descricao || '')}</div>

                            <div class="plan-actions">
                                     <a href="${p.web_show || ('/planos/' + p.id)}" class="btn-icon btn-ghost" title="Ver" aria-label="Ver Plano">
                                         <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                     </a>
                                           <a href="${p.web_edit || ('/planos/' + p.id + '/edit')}" class="btn-icon btn-warning" title="Editar" aria-label="Editar">
                                   <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4 12.5-12.5z"/></svg>
                               </a>
                               <form action="${p.web_delete || ('/planos/' + p.id)}" method="POST" style="display:inline-block; margin-left:6px;">
                                   <input type="hidden" name="_token" value="${csrfToken}">
                                   <input type="hidden" name="_method" value="DELETE">
                                   <button type="submit" class="btn-icon btn-danger" title="Apagar" aria-label="Apagar" onclick="return confirm('Apagar plano?')">
                                       <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2v2"/></svg>
                                   </button>
                               </form>
                        </div>
                    </article>`;
            });
            html += '</div>';
            html += renderLoadMore();
            lista.innerHTML = html;
            // attach delete handlers if needed later (delegation could be used)
            lista.querySelectorAll('.btn-remove').forEach(b => b.addEventListener('click', function(){
                const id = this.getAttribute('data-id');
                if(!id) return;
                if(!confirm('Confirma apagar este plano?')) return;
                // create a form and submit to ensure CSRF token is included for non-AJAX fallback
                const tokenMeta = document.querySelector('meta[name="csrf-token"]');
                let token = tokenMeta ? tokenMeta.getAttribute('content') : '';
                if(!token){
                    const holder = document.getElementById('pageCsrfHolder');
                    const holderInput = holder ? holder.querySelector('input[name="_token"]') : null;
                    if(holderInput) token = holderInput.value;
                }
                if(!token){
                    const anyInput = document.querySelector('input[name="_token"]');
                    if(anyInput) token = anyInput.value;
                }
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = `/planos/${id}`;
                form.style.display = 'none';
                const inp = document.createElement('input'); inp.type = 'hidden'; inp.name = '_token'; inp.value = token || ''; form.appendChild(inp);
                const method = document.createElement('input'); method.type = 'hidden'; method.name = '_method'; method.value = 'DELETE'; form.appendChild(method);
                document.body.appendChild(form);
                form.submit();
            }));
        }

        function renderLoadMore(){
            if(!_hasMore) return '';
            return `<div style="display:flex;justify-content:center;margin:16px 0;">
                <button type="button" id="loadMorePlanos" class="btn btn-ghost">Carregar mais</button>
            </div>`;
        }

        function attachLoadMore(){
            const btn = document.getElementById('loadMorePlanos');
            if(!btn) return;
            btn.addEventListener('click', function(){
                loadPlanosPage(_page + 1, true);
            });
        }

        // Estado do filtro de template (clique nos cards de resumo)
        let _activeTemplateId = null;

        function setTemplateFilter(id, name){
            _activeTemplateId = id;
            document.querySelectorAll('.tpl-item').forEach(function(el){
                const active = el.getAttribute('data-template-id') == id;
                el.style.borderColor = active ? '#f7b500' : 'rgba(231,214,137,0.4)';
                el.style.boxShadow   = active ? '0 0 0 2px rgba(247,181,0,0.35)' : '';
                el.style.background  = active ? '#fffbe7' : '#fff';
            });
            const bar  = document.getElementById('activePlanFilter');
            const nm   = document.getElementById('activePlanFilterName');
            if(bar)  bar.style.display = 'flex';
            if(nm)   nm.textContent    = name;
            loadPlanosPage(1, false);
        }

        function clearTemplateFilter(){
            _activeTemplateId = null;
            document.querySelectorAll('.tpl-item').forEach(function(el){
                el.style.borderColor = 'rgba(231,214,137,0.4)';
                el.style.boxShadow   = '';
                el.style.background  = '#fff';
            });
            const bar = document.getElementById('activePlanFilter');
            if(bar) bar.style.display = 'none';
            loadPlanosPage(1, false);
        }

        function clearAllFilters(){
            _activeTemplateId = null;
            input.value = '';
            var ids = ['filtroEstado','filtroTipo','filtroVencimento'];
            ids.forEach(function(id){ var el = document.getElementById(id); if(el) el.value = ''; });
            var fDias = document.getElementById('filtroDias');
            if(fDias) fDias.value = 5;
            var labelDias = document.getElementById('labelDias');
            if(labelDias) labelDias.style.display = 'none';
            if(fDias) fDias.style.display = 'none';
            document.querySelectorAll('.tpl-item').forEach(function(el){
                el.style.borderColor = 'rgba(231,214,137,0.4)';
                el.style.boxShadow   = '';
                el.style.background  = '#fff';
            });
            var bar = document.getElementById('activePlanFilter');
            if(bar) bar.style.display = 'none';
            loadPlanosPage(1, false);
        }

        // Cards de resumo: clique filtra por template
        document.querySelectorAll('.tpl-item').forEach(function(el){
            el.addEventListener('click', function(){
                var tid   = this.getAttribute('data-template-id');
                var tname = this.getAttribute('data-template-name');
                if(!tid) return;
                if(_activeTemplateId == tid) clearTemplateFilter();
                else setTemplateFilter(tid, tname);
            });
        });
        var clearFilterBtn = document.getElementById('clearPlanFilter');
        if(clearFilterBtn) clearFilterBtn.addEventListener('click', clearTemplateFilter);

        // Mostrar/ocultar campo dias consoante vencimento = avencer
        var fVencEl = document.getElementById('filtroVencimento');
        if(fVencEl) fVencEl.addEventListener('change', function(){
            var show = this.value === 'avencer';
            var lbl  = document.getElementById('labelDias');
            var inp2 = document.getElementById('filtroDias');
            if(lbl)  lbl.style.display  = show ? 'inline' : 'none';
            if(inp2) inp2.style.display = show ? 'inline-block' : 'none';
            loadPlanosPage(1, false);
        });

        // Estado e tipo devem filtrar a base completa, não só a primeira página carregada.
        ['filtroEstado','filtroTipo'].forEach(function(id){
            var el = document.getElementById(id);
            if(el) el.addEventListener('change', function(){ loadPlanosPage(1, false); });
        });
        var fDiasEl = document.getElementById('filtroDias');
        if(fDiasEl) fDiasEl.addEventListener('input', applyFiltersAndRender);

        // Botão limpar
        var btnLimpar = document.getElementById('btnLimparFiltros');
        if(btnLimpar) btnLimpar.addEventListener('click', clearAllFilters);

        // Pesquisa textual: filtra localmente (mesmo padrão que alertas)
        function debounce(fn, wait){ var t; return function(){ clearTimeout(t); t = setTimeout(fn, wait); }; }
        input.addEventListener('input', debounce(function(){ loadPlanosPage(1, false); }, 350));
        input.addEventListener('keydown', function(e){ if(e.key==='Enter'){ e.preventDefault(); loadPlanosPage(1, false); } });

        function buildQuery(page){
            const params = new URLSearchParams();
            if(input.value) params.set('busca', input.value.trim());
            const estado = document.getElementById('filtroEstado')?.value || '';
            const tipo = document.getElementById('filtroTipo')?.value || '';
            const templateId = _activeTemplateId;
            if(estado) params.set('estado', estado);
            if(tipo) params.set('tipo', tipo);
            if(templateId) params.set('template_id', templateId);
            params.set('limit', String(_pageSize));
            params.set('page', String(page));
            return params.toString();
        }

        function loadPlanosPage(page, append, requestVersion){
            const base = (window.planosConfig && window.planosConfig.planosApi ? window.planosConfig.planosApi : '/api/planos');
            const query = buildQuery(page);
            if(!append){
                requestVersion = ++_requestVersion;
                lista.innerHTML = '<div style="padding:12px 0">A carregar…</div>';
                _planosData = [];
                _page = 1;
                _hasMore = true;
            }
            requestVersion = requestVersion || _requestVersion;
            fetch(base + (query ? ('?' + query) : ''), { headers: headers, credentials: 'same-origin' })
                .then(function(r){ return r.ok ? r.json() : Promise.reject(); })
                .then(function(json){
                    if(requestVersion !== _requestVersion) return;
                    const items = Array.isArray(json) ? json : [];
                    if(append){
                        _planosData = _planosData.concat(items);
                        _page = page;
                    } else {
                        _planosData = items;
                        _page = page;
                    }
                    _hasMore = items.length === _pageSize;
                    // O filtro de vencimento usa diasRestantes calculados no servidor.
                    // Carrega as páginas do estado/tipo selecionado antes de aplicar esse filtro.
                    if(document.getElementById('filtroVencimento')?.value && _hasMore){
                        loadPlanosPage(_page + 1, true, requestVersion);
                        return;
                    }
                    applyFiltersAndRender();
                    attachLoadMore();
                })
                .catch(function(){ if(requestVersion === _requestVersion) lista.innerHTML = '<p>Erro ao carregar planos.</p>'; });
        }

        try{
            window.__refreshPlanos = function(){ loadPlanosPage(1, false); };
            loadPlanosPage(1, false);
        }catch(_){ }
    })();

    // Auto-open create form when returning with success flash
    (function(){
        try{
            const container = document.getElementById('planCreateContainer');
            const btn = document.getElementById('openCreatePlano');
            const successAlert = document.querySelector('.alert.alert-success');
            if(container && btn && successAlert){
                container.style.display = 'block';
                btn.textContent = 'Fechar formulário';
                try{ if(typeof window.loadTemplates === 'function') window.loadTemplates(); }catch(_){ }
                setTimeout(() => {
                    const first = container.querySelector('input, select, textarea');
                    if(first) try{ first.focus(); first.scrollIntoView({behavior:'smooth', block:'center'}); }catch(_){ }
                }, 60);
            }
        }catch(_){ }
    })();

    // Toggle inline create form
    (function(){
        const btn = document.getElementById('openCreatePlano');
        const container = document.getElementById('planCreateContainer');
        if(!btn || !container) return;
        btn.addEventListener('click', function(e){
            e.preventDefault();
            const isHidden = window.getComputedStyle(container).display === 'none';
            if(isHidden){
                container.style.display = 'block';
                try{ if(typeof window.loadTemplates === 'function') window.loadTemplates(); }catch(_){ }
                setTimeout(() => { const first = container.querySelector('input, select, textarea'); if(first) try{ first.focus(); first.scrollIntoView({behavior:'smooth', block:'center'}); }catch(_){ } }, 60);
                btn.textContent = 'Fechar formulário';
            } else {
                container.style.display = 'none';
                btn.textContent = 'Cadastrar Plano';
            }
        });
    })();

    // Populate clients into #clientePlano
    (function(){
        document.addEventListener('DOMContentLoaded', function(){
            const clienteSelect = document.getElementById('clientePlano');
            if(!clienteSelect) return;
            const url = (window.planosConfig && window.planosConfig.clientesJson) ? window.planosConfig.clientesJson : '/clientes';
            fetch(url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(response => response.ok ? response.json() : Promise.reject())
                .then(list => {
                    const items = Array.isArray(list) ? list : (list.data || []);
                    items.forEach(c => {
                        try {
                            const opt = document.createElement('option');
                            opt.value = c.id;
                            opt.textContent = (c.nome || c.name) + (c.bi ? ' — ' + c.bi : '');
                            clienteSelect.appendChild(opt);
                        } catch(_) { }
                    });
                })
                .catch(() => { });
        });
    })();

// (end of planos.js)
