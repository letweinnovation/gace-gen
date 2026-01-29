@extends('layouts.app')

@section('content')
    <div class="glass-card fade-in" style="height: 90vh; display: flex; flex-direction: column;">
        <div
            style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem; padding: 0.5rem 0; background: #f8fafc; border-radius: 10px; border: 1px solid #e2e8f0; padding: 0.75rem 1rem;">
            <div style="display: flex; gap: 1rem; align-items: center;">
                <!-- Reset Moved to Right -->

                <div style="height: 24px; width: 1px; background: #e2e8f0; margin: 0 4px;"></div>

                <div style="display: flex; gap: 0.75rem; align-items: center;">
                    <div style="display: flex; flex-direction: column; scale: 0.9;">
                        <label style="font-size: 0.75rem; display:flex; align-items:center; gap:4px; cursor:pointer;">
                            <input type="radio" name="p-type" value="all" checked onchange="filterProfileOptions()"> Todos
                        </label>
                        <label style="font-size: 0.75rem; display:flex; align-items:center; gap:4px; cursor:pointer;">
                            <input type="radio" name="p-type" value="unique" onchange="filterProfileOptions()"> Único (1)
                        </label>
                        <label style="font-size: 0.75rem; display:flex; align-items:center; gap:4px; cursor:pointer;">
                            <input type="radio" name="p-type" value="multi" onchange="filterProfileOptions()"> Grupos (>1)
                        </label>
                    </div>

                    <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">👤 Perfil:</span>
                    <select id="profile-selector" onchange="loadProfile(this.value)"
                        style="width: 200px; padding: 0.4rem; font-size: 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; outline: none;">
                        <option value="" data-count="-1">- Selecione um Perfil -</option>
                        @foreach($gaceProfiles as $p)
                            <option value="{{ $p->id }}" data-count="{{ $p->resource_count }}">{{ $p->nome }}</option>
                        @endforeach
                    </select>

                    <span style="font-size: 0.85rem; font-weight: 600; color: #64748b;">👁️ Visão:</span>
                    <select id="profile-view-mode" onchange="applyProfileView()"
                        style="width: 140px; padding: 0.4rem; font-size: 0.85rem; border: 1px solid #cbd5e1; border-radius: 6px; outline: none;">
                        <option value="highlight">Evidenciar</option>
                        <option value="filter">Filtrar</option>
                    </select>
                </div>
            </div>
            <div style="display: flex; gap: 0.75rem; align-items: center;">
                <button class="btn" style="background-color: #ef4444; color: white; border-radius: 8px; gap: 6px;"
                    onclick="window.openMissingProfileModal()">
                    <span>⚠️</span> Recurso sem perfil
                </button>


                <button class="btn" style="background-color: var(--primary); border-radius: 8px; gap: 6px;"
                    onclick="openCreateModal()">
                    <span>➕</span> New Resource
                </button>
                <button class="btn btn-outline" onclick="resetEditor()" style="gap: 6px; border-radius: 8px;">
                    <span>🔄</span> Reset
                </button>
            </div>
        </div>

        <!-- Collapsible JSON Input Panel -->
        <div class="glass-card" style="margin-bottom: 1.5rem; padding: 0.5rem 1rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; cursor: pointer;"
                onclick="toggleJsonPanel()">
                <h3 style="margin: 0; font-size: 1rem; color: var(--text-heading);">📥 Source JSON Input <span
                        id="json-indicator" style="font-size: 0.8rem; color: var(--text-muted); font-weight: normal;">(Click
                        to expand)</span></h3>
                <span id="panel-chevron">▼</span>
            </div>

            <div id="json-panel-content"
                style="display: none; margin-top: 1rem; border-top: 1px solid var(--glass-border); padding-top: 1rem;">
                <textarea id="json-input" rows="6" placeholder="Paste your full JSON here..."
                    style="width: 100%; font-family: monospace; font-size: 0.85rem; padding: 0.5rem; border: 1px solid #cbd5e1; border-radius: 6px; resize: vertical; margin-bottom: 1rem;"></textarea>

                <div style="display: flex; justify-content: flex-end; gap: 0.5rem;">
                    <button class="btn" onclick="loadFromInput()">Validate & Load</button>
                    <button class="btn btn-primary" onclick="generate()"
                        style="background-color: var(--warning); color: #000;">Generate SQL/JSON</button>
                </div>
            </div>
        </div>

        <!-- Global Filter -->
        <div style="margin-bottom: 0.5rem; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <span style="font-size: 1.2rem;">🔍</span>
            <input type="text" id="global-filter" placeholder="Pesquisar (use , ou ; para múltiplos termos)..."
                oninput="filterAll(this.value)"
                style="flex: 1; min-width: 200px; padding: 0.75rem 1rem; font-size: 1rem; border: 2px solid var(--primary); border-radius: 8px; outline: none; box-shadow: 0 2px 4px rgba(0,0,0,0.1);">
            <button class="btn btn-secondary" onclick="clearFilters()" style="padding: 0.5rem 0.75rem;">Limpar</button>
        </div>

        <!-- Quick Filters -->
        <div style="margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem; flex-wrap: wrap;">
            <span style="font-size: 0.8rem; color: var(--text-muted); margin-right: 4px;">Filtros rápidos:</span>
            <button class="btn" onclick="filterInactiveGace()"
                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; background: #fef2f2; color: #dc2626; border: 1px solid #fca5a5;">
                🔴 Inativos GACE
            </button>
            <button class="btn" onclick="filterInactiveWms()"
                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; background: #fef2f2; color: #dc2626; border: 1px solid #fca5a5;">
                🔴 Inativos WMS
            </button>
            <button class="btn" onclick="filterAll('inactive')"
                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; background: #fffbeb; color: #d97706; border: 1px solid #fcd34d;">
                ⚠️ Todos Inativos
            </button>
            <button class="btn" onclick="filterGhostsGace()"
                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; background: #faf5ff; color: #7c3aed; border: 1px dashed #c4b5fd;">
                👻 Fantasmas GACE
            </button>
            <button class="btn" onclick="filterGhostsWms()"
                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; background: #faf5ff; color: #7c3aed; border: 1px dashed #c4b5fd;">
                👻 Fantasmas WMS
            </button>
            <button class="btn" onclick="filterOnlyProblems()"
                style="padding: 0.4rem 0.75rem; font-size: 0.8rem; background: #f0fdf4; color: #166534; border: 1px solid #bbf7d0;">
                🙈 Ocultar OK
            </button>
        </div>

        <!-- Status Legend (Collapsible) -->
        <div id="status-legend"
            style="display: block; margin-bottom: 1rem; padding: 1rem; background: #f8fafc; border-radius: 8px; border: 1px solid #e2e8f0;">
            <h4 style="margin: 0 0 0.75rem 0; font-size: 0.95rem; color: var(--text-heading);">📊 Legenda de Status</h4>
            <div
                style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 0.5rem; font-size: 0.8rem;">
                <div
                    style="display: flex; align-items: center; gap: 6px; padding: 4px 8px; background: #f0fdf4; border-radius: 4px; border: 1px solid #22c55e;">
                    <span>✅</span> <strong>OK</strong> - Presente e Ativo
                </div>
                <div
                    style="display: flex; align-items: center; gap: 6px; padding: 4px 8px; background: #fffbeb; border-radius: 4px; border: 1px solid #f59e0b;">
                    <span>⚠️</span> <strong>Inativo</strong> - Presente mas Inativo
                </div>
                <div
                    style="display: flex; align-items: center; gap: 6px; padding: 4px 8px; background: #fef2f2; border-radius: 4px; border: 1px solid #ef4444;">
                    <span>❌</span> <strong>Faltando</strong> - Não existe no sistema
                </div>
                <div
                    style="display: flex; align-items: center; gap: 6px; padding: 4px 8px; background: #faf5ff; border-radius: 4px; border: 1px dashed #a855f7;">
                    <span>👻</span> <strong>Fantasma</strong> - Item órfão (ex: existe no GACE mas não no WMS)
                </div>

            </div>
            <div
                style="margin-top: 0.75rem; padding-top: 0.75rem; border-top: 1px solid #e2e8f0; font-size: 0.75rem; color: #64748b;">
                <strong>Regra:</strong> Um item só fica <span style="color:#22c55e; font-weight:bold;">VERDE</span> se
                estiver presente E ativo nos <strong>3 sistemas</strong> (JSON + GACE + WMS).
            </div>
        </div>

        <!-- 3 Columns -->
        <div style="display: grid; grid-template-columns: 0.85fr 1.075fr 1.075fr; gap: 1rem; flex: 1; min-height: 0;">

            <!-- Column 1: JSON Input Resources -->
            <div class="column-panel">
                <h3>📂 JSON Input</h3>
                <div class="scroll-custom pool-container" id="json-pool">
                    <div style="text-align: center; color: var(--text-muted); padding: 2rem;">
                        Paste JSON above to load items
                    </div>
                </div>
            </div>

            <!-- Column 2: GACE Database Resources -->
            <div class="column-panel">
                <h3>💾 GACE Database <span style="font-size:0.7em; opacity:0.6;">({{ count($gaceResources) }})</span></h3>
                <input type="text" placeholder="Search GACE resources..." oninput="filterGace(this.value)"
                    style="margin-bottom: 0.5rem; padding: 0.5rem;">

                <div class="scroll-custom pool-container" id="gace-pool">
                    @foreach($gaceResources as $res)
                        <div class="draggable-item gace-item" draggable="true" ondragstart="drag(event)"
                            data-recurso="{{ $res->codigo }}" data-descricao="{{ $res->descricao }}"
                            data-active="{{ $res->indInativo == 1 ? 'false' : 'true' }}"
                            data-has-unique-profile="{{ $res->has_unique_profile ? 'true' : 'false' }}"
                            style="{{ $res->indInativo == 1 ? 'opacity: 0.6; background: #f1f5f9; border-left: 3px solid #cbd5e1;' : '' }}; position: relative;">
                            <button onclick="filterByRecurso('{{ $res->codigo }}')"
                                style="position: absolute; top: 5px; right: 5px; background: none; border: none; cursor: pointer; font-size: 0.8rem; opacity: 0.5; padding: 2px;"
                                title="Filtrar por este recurso">🔍</button>
                            @if(!$res->has_unique_profile)
                                <span style="position: absolute; bottom: 5px; right: 5px; font-size: 0.8rem;"
                                    title="Sem perfil único (exclusivo)...">🚩</span>
                            @endif
                            <div class="item-head" style="display:flex; align-items:center; gap:4px;">
                                <span style="font-weight:700;">{{ $res->codigo }}</span>
                                @if($res->indInativo == 1)
                                    <span
                                        style="font-size:0.6rem; background:#94a3b8; color:white; padding:1px 3px; border-radius:3px;">INACTIVE</span>
                                @endif
                            </div>
                            <div class="item-sub">{{ $res->descricao }}</div>
                        </div>
                    @endforeach
                </div>

                <button class="btn" onclick="openFixDatabaseModal()"
                    style="width: 100%; margin-top: 0.5rem; padding: 0.5rem; background: linear-gradient(135deg, #f59e0b, #d97706); color: white; border: none; border-radius: 6px; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    <span>🔧</span> Corrigir Banco Baseado no JSON
                </button>
            </div>

            <!-- Column 3: GTIWMS Menu Tree -->
            <div class="column-panel">
                <h3>🌲 GTIWMS Menu</h3>
                <div class="scroll-custom pool-container" id="menu-tree">
                    @foreach($menuTree as $cat)
                        <div class="tree-category">
                            <div class="cat-header">
                                <span>📁 {{ $cat['label'] }}</span>
                                <!-- Drop zone for Category -->
                                <div class="drop-target" data-cat-id="{{ $cat['id'] }}" ondrop="drop(event)"
                                    ondragover="allowDrop(event)">
                                    + Drop Here
                                </div>
                            </div>
                            <div class="cat-items" id="cat-items-{{ $cat['id'] }}">
                                @foreach($cat['items'] as $item)
                                    <div class="draggable-item tree-item" data-recurso="{{ $item['recurso'] }}"
                                        data-category="{{ $cat['label'] }}"
                                        data-active="{{ isset($item['ativo']) && $item['ativo'] == 0 ? 'false' : 'true' }}"
                                        data-has-unique-profile="true" {{-- Default to true for now, will be synced --}}
                                        style="{{ isset($item['ativo']) && $item['ativo'] == 0 ? 'opacity: 0.6; background: #f1f5f9;' : '' }}; position: relative; cursor: grab;">
                                        <button onclick="filterByRecurso('{{ $item['recurso'] }}')"
                                            style="position: absolute; top: 5px; right: 5px; background: none; border: none; cursor: pointer; font-size: 0.8rem; opacity: 0.5; padding: 2px;"
                                            title="Filtrar por este recurso">🔍</button>

                                        <div class="item-head" style="display:flex; align-items:center; gap:4px;">
                                            <span style="font-weight:700;">{{ $item['recurso'] }}</span>
                                            @if(isset($item['ativo']) && $item['ativo'] == 0)
                                                <span
                                                    style="font-size:0.6rem; background:#94a3b8; color:white; padding:1px 3px; border-radius:3px;">INACTIVE</span>
                                            @endif
                                        </div>
                                        <div class="item-sub">📄 {{ $item['label'] }}</div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
                <button class="btn" onclick="openDeleteWmsModal()"
                    style="width: 100%; margin-top: 0.5rem; padding: 0.5rem; background: linear-gradient(135deg, #ef4444, #b91c1c); color: white; border: none; border-radius: 6px; font-size: 0.85rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 6px;">
                    <span>🗑️</span> Excluir inativos (GACE & WMS)
                </button>
            </div>
        </div>

        <!-- Hidden Output Area -->
        <div id="output-modal" class="modal" style="display:none;">
            <div class="modal-content glass-card">
                <h3>Generated Updates</h3>
                <button class="btn-close" onclick="closeModal()">×</button>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; height: 400px;">
                    <textarea id="out-json" readonly style="font-family: monospace;"></textarea>
                    <textarea id="out-sql" readonly style="font-family: monospace;"></textarea>
                </div>
            </div>
        </div>



        <!-- Create Resource Modal -->
        <div id="create-modal" class="modal" style="display:none;">
            <div class="modal-content glass-card" style="max-width: 600px;">
                <h3>Create New Resource</h3>
                <button class="btn-close" onclick="closeCreateModal()">×</button>

                <div style="margin-top: 1rem;">
                    <label>Resource Code (e.g. entregarPedido)</label>
                    <input type="text" id="new-res-code">

                    <label>Description</label>
                    <input type="text" id="new-res-desc">

                    <div style="margin-bottom: 1.5rem; display: flex; flex-direction: column; gap: 0.5rem;">
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <input type="checkbox" id="isolated-profile" style="width:auto; margin:0;" checked
                                onchange="toggleCreateResourceProfileFields()">
                            <label style="margin:0; display:inline;">Create Isolated Profile</label>
                        </div>

                        <div id="create-res-profile-fields" style="padding-left: 1.5rem; display: block;">
                            <label style="font-size: 0.75rem; color: #64748b; display: block;">Profile ID</label>
                            <input type="text" id="new-res-perf-id"
                                style="width: 100%; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px; margin-bottom: 0.4rem; font-family: monospace; font-size: 0.8rem;">

                            <label style="font-size: 0.75rem; color: #64748b; display: block;">Profile Name</label>
                            <input type="text" id="new-res-perf-name"
                                style="width: 100%; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px; margin-bottom: 0.4rem;">

                            <label style="font-size: 0.75rem; color: #64748b; display: block;">Profile Description</label>
                            <input type="text" id="new-res-perf-desc"
                                style="width: 100%; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px;">
                        </div>
                    </div>

                    <label>Add to Existing Profiles:</label>
                    <select id="profile-select" multiple style="height: 150px; background: white;">
                        @foreach($gaceProfiles as $p)
                            <option value="{{ $p->id }}">{{ $p->nome }}</option>
                        @endforeach
                    </select>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: -1rem; margin-bottom: 1rem;">Hold
                        Ctrl/Cmd to select multiple.</p>

                    <div style="text-align: right; display: flex; justify-content: flex-end; gap: 0.5rem;">
                        <button class="btn" onclick="addResourceToJson()"
                            style="background-color: #22c55e; color: white;">Add to JSON</button>
                        <button class="btn btn-secondary" onclick="submitCreateResource()">Generate SQL Only</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Missing Profile Modal -->
        <div id="missing-profile-modal"
            style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); justify-content: center; align-items: center; z-index: 10000;">
            <div class="glass-card" onclick="event.stopPropagation()"
                style="width: 800px; max-width: 90%; max-height: 80vh; display: flex; flex-direction: column; background: white; padding: 0;">

                <div
                    style="padding: 1rem; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
                    <h3 style="margin: 0; font-size: 1.1rem; color: #ef4444;">⚠️ Recursos Sem Perfil Próprio</h3>
                    <button onclick="window.closeMissingProfileModal()"
                        style="background: none; border: none; font-size: 1.5rem; cursor: pointer;">&times;</button>
                </div>

                <div style="padding: 1rem; overflow-y: auto; flex: 1; background: #f8fafc;">
                    <p style="font-size: 0.9rem; color: #64748b; margin-bottom: 1rem;">
                        Os seguintes recursos <strong>não possuem</strong> nenhum perfil exclusivo (um perfil que dê acesso
                        somente a este recurso), independente do nome do perfil.
                    </p>

                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 0.75rem;">
                        @forelse($resourcesWithoutProfile as $res)
                            <div
                                style="background: white; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.75rem; display: flex; align-items: flex-start; gap: 8px;">
                                <span style="font-size: 1.2rem;">🚩</span>
                                <div>
                                    <div style="font-weight: 700; font-size: 0.9rem; color: #334155;">{{ $res->codigo }}</div>
                                    <div style="font-size: 0.8rem; color: #64748b;">{{ $res->descricao }}</div>
                                    <div style="font-size: 0.7rem; color: #ef4444; margin-top: 4px;">Atualmente:
                                        {{ $res->indInativo ? 'Inativo' : 'Ativo' }}
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div style="grid-column: 1 / -1; padding: 2rem; text-align: center; color: #22c55e;">
                                <div style="font-size: 2rem; margin-bottom: 0.5rem;">✅</div>
                                <div>Todos os recursos possuem perfil único!</div>
                            </div>
                        @endforelse
                    </div>
                </div>

                <div style="padding: 1rem; border-top: 1px solid #e2e8f0; text-align: right; background: white;">
                    <button class="btn btn-secondary" onclick="window.closeMissingProfileModal()">Fechar</button>
                </div>
            </div>
        </div>

        <!-- SQL Display Modal (Reused for Create Resource Output) -->
        <div id="sql-modal" class="modal" style="display:none;">
            <div class="modal-content glass-card">
                <h3>Resource Creation SQL</h3>
                <button class="btn-close" onclick="document.getElementById('sql-modal').style.display='none'">×</button>
                <textarea id="created-sql" rows="15" readonly
                    style="font-family: monospace; width: 100%; margin-top: 1rem;"></textarea>
            </div>
        </div>

        <!-- Fix Database Modal -->
        <div id="fix-database-modal" class="modal" style="display:none;">
            <div class="modal-content glass-card">
                <h3>Correção de Banco de Dados</h3>
                <button class="btn-close" onclick="closeFixDatabaseModal()">×</button>
                <div id="fix-database-content" style="padding: 1rem; overflow-y: auto; max-height: 60vh;"></div>
                <div style="padding: 1rem; border-top: 1px solid #e2e8f0; text-align: right;">
                    <button class="btn" onclick="copyAllFixQueries()"
                        style="background: #3b82f6; color: white; margin-right: 0.5rem;">📋 Copiar Tudo</button>
                    <button class="btn btn-secondary" onclick="closeFixDatabaseModal()">Fechar</button>
                </div>
            </div>
        </div>

        <!-- Delete WMS Modal -->
        <div id="delete-wms-modal" class="modal" style="display:none;">
            <div class="modal-content glass-card">
                <h3>Excluir Itens Inativos (GTIWMS)</h3>
                <button class="btn-close" onclick="closeDeleteWmsModal()">×</button>
                <div id="delete-wms-content" style="padding: 1rem; overflow-y: auto; max-height: 60vh;"></div>
                <div style="padding: 1rem; border-top: 1px solid #e2e8f0; text-align: right;">
                    <button class="btn" onclick="copyAllDeleteWmsQueries()"
                        style="background: #3b82f6; color: white; margin-right: 0.5rem;">📋 Copiar Tudo</button>
                    <button class="btn btn-secondary" onclick="closeDeleteWmsModal()">Fechar</button>
                </div>
            </div>
        </div>

        <!-- Resource Options Modal -->
        <div id="resource-options-modal" class="modal" style="display:none;">
            <div class="modal-content glass-card" style="max-width: 400px;">
                <h3>Resource Options</h3>
                <button class="btn-close"
                    onclick="document.getElementById('resource-options-modal').style.display='none'">×</button>
                <div style="padding: 1rem;">
                    <h4 id="opt-res-code" style="margin-top:0; color: var(--text-heading);"></h4>
                    <div style="display: flex; flex-direction: column; gap: 0.5rem; margin-top: 1rem;">
                        <button class="btn" onclick="removeResourceFromJson()"
                            style="background-color: #ef4444; color: white; justify-content: flex-start;">
                            <span>🗑️</span> Remove from JSON
                        </button>
                    </div>
                </div>
            </div>
        </div>


        <!-- Import Resource Modal -->
        <div id="import-modal" class="modal" style="display:none;">
            <div class="modal-content glass-card" style="max-width: 500px;">
                <h3>Import Ghost Resource</h3>
                <button class="btn-close" onclick="document.getElementById('import-modal').style.display='none'">×</button>
                <div style="padding: 1rem;">
                    <!-- Resource Details -->
                    <div
                        style="background: #f8fafc; padding: 0.75rem; border-radius: 6px; margin-bottom: 1rem; border: 1px solid #e2e8f0;">
                        <div style="font-size: 0.75rem; color: #64748b; text-transform: uppercase; font-weight: bold;">
                            Resource Code</div>
                        <div id="import-code"
                            style="font-size: 1.1rem; font-weight: 700; color: #334155; margin-bottom: 0.5rem;"></div>

                        <label
                            style="font-size: 0.75rem; color: #64748b; display: block; margin-bottom: 2px;">Description</label>
                        <input type="text" id="import-desc"
                            style="width: 100%; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px;">
                    </div>

                    <!-- Profile Options -->
                    <div style="display: flex; flex-direction: column; gap: 1rem;">

                        <!-- Exclusive Profile -->
                        <div
                            style="background: white; border: 1px solid #cbd5e1; padding: 0.75rem; border-radius: 6px; display: flex; flex-direction: column; gap: 0.5rem;">

                            <div style="display: flex; align-items: flex-start; gap: 0.5rem;">
                                <input type="checkbox" id="import-exclusive" checked style="margin-top: 4px;"
                                    onchange="toggleImportProfileFields()">
                                <div>
                                    <label for="import-exclusive"
                                        style="font-weight: 600; display: block; cursor: pointer;">Generate Exclusive
                                        Profile</label>
                                    <div style="font-size: 0.8rem; color: #64748b;">Creates a new profile with full
                                        permission.</div>
                                </div>
                            </div>

                            <div id="import-profile-fields"
                                style="margin-top: 0.5rem; padding-left: 1.5rem; display: block;">
                                <label style="font-size: 0.75rem; color: #64748b; display: block;">Profile ID</label>
                                <input type="text" id="import-profile-id"
                                    style="width: 100%; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px; margin-bottom: 0.4rem; font-family: monospace; font-size: 0.8rem;">

                                <label style="font-size: 0.75rem; color: #64748b; display: block;">Profile Name</label>
                                <input type="text" id="import-profile-name-input"
                                    style="width: 100%; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px; margin-bottom: 0.4rem;">

                                <label style="font-size: 0.75rem; color: #64748b; display: block;">Profile
                                    Description</label>
                                <input type="text" id="import-profile-desc"
                                    style="width: 100%; padding: 0.3rem; border: 1px solid #cbd5e1; border-radius: 4px;">
                            </div>
                        </div>

                        <!-- Add to Existing Profiles -->
                        <div>
                            <label style="font-weight: 600; margin-bottom: 0.5rem; display: block;">Add to Existing
                                Profiles:</label>
                            <select id="import-profiles" multiple
                                style="width: 100%; height: 120px; padding: 0.4rem; border: 1px solid #cbd5e1; border-radius: 6px;">
                                <!-- Populated via JS -->
                            </select>
                            <p style="font-size: 0.75rem; color: #64748b; margin-top: 4px;">Hold Ctrl/Cmd to select multiple
                                profiles.</p>
                        </div>

                    </div>

                    <div style="margin-top: 1.5rem; display: flex; justify-content: flex-end; gap: 0.5rem;">
                        <button class="btn btn-secondary"
                            onclick="document.getElementById('import-modal').style.display='none'">Cancel</button>
                        <button class="btn" style="background: var(--primary); color: white;"
                            onclick="executeImport()">Confirm Import</button>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <style>
        .column-panel {
            background: white;
            border: 1px solid var(--glass-border);
            border-radius: 12px;
            display: flex;
            flex-direction: column;
            padding: 1rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.1);
        }

        .column-panel h3 {
            margin-bottom: 1rem;
            font-size: 1.1rem;
            color: var(--text-heading);
            border-bottom: 2px solid #f1f5f9;
            padding-bottom: 0.5rem;
        }

        .pool-container {
            flex: 1;
            overflow-y: auto;
            padding-right: 5px;
        }

        .draggable-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 0.5rem;
            margin-bottom: 0.4rem;
            cursor: grab;
            transition: all 0.2s;
            font-size: 0.85rem;
        }

        .draggable-item:hover {
            border-color: var(--primary);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
        }

        .item-head {
            font-weight: 600;
            color: #334155;
            font-size: 0.9rem;
        }

        .item-sub {
            font-size: 0.7rem;
            color: #64748b;
            margin-top: 1px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }

        /* Tree Styles */
        .tree-category {
            margin-bottom: 1rem;
        }

        .cat-header {
            font-weight: 700;
            color: #475569;
            padding: 0.5rem;
            background: #f1f5f9;
            border-radius: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .cat-items {
            padding-left: 0.75rem;
            margin-top: 0.4rem;
            border-left: 1px solid #e2e8f0;
        }

        .flex-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            width: 100%;
            overflow: hidden;
            min-height: 2.2rem;
            white-space: nowrap;
        }

        .card-main {
            display: flex;
            align-items: center;
            gap: 6px;
            flex: 1;
            min-width: 0;
            overflow: hidden;
        }

        .card-icon {
            font-size: 0.9rem;
            opacity: 0.7;
            flex-shrink: 0;
        }

        .card-label {
            font-weight: 600;
            color: #334155;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .card-code {
            font-size: 0.75rem;
            color: #94a3b8;
            margin-left: 6px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        .card-info-side {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
            margin-right: 18px;
            /* space for the search icon */
        }

        .tree-item {
            padding: 0.3rem 0.4rem;
            font-size: 0.85rem;
            border-bottom: 1px solid #f8fafc;
        }

        .drop-target {
            font-size: 0.7rem;
            background: white;
            border: 1px dashed #cbd5e1;
            padding: 2px 8px;
            border-radius: 4px;
            color: var(--primary);
            cursor: pointer;
        }

        .drop-target.drag-over {
            background: #eff6ff;
            border-color: var(--primary);
        }

        .scroll-custom::-webkit-scrollbar {
            width: 6px;
        }

        .scroll-custom::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 3px;
        }

        /* Modal */
        .modal {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0, 0, 0, 0.5);
            z-index: 100;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .modal-content {
            width: 80%;
            max-width: 900px;
            background: white;
            position: relative;
        }

        .btn-close {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* Profile Layer Styles */
        .profile-excluded {
            opacity: 0.25 !important;
            filter: grayscale(0.9);
            transition: opacity 0.3s;
        }

        .profile-highlight {
            border: 2px solid var(--primary) !important;
            box-shadow: 0 0 8px rgba(37, 99, 235, 0.3) !important;
            transform: scale(1.01);
            z-index: 10;
        }

        .profile-excluded:hover {
            opacity: 0.5 !important;
        }

        .tree-category.profile-hidden {
            display: none !important;
        }
    </style>

    <script>
            let currentDrag =            null;

            // Explicitly attach to window to ensure global availability
            window.filterByRecurso = function (recurso) {
                const filterInput = document.getElementById('global-filter');
                if (filterInput.value === recurso) {
                                        filterInput.value = '';
                                        window.filterAll('');
                                    } else {
                                        filterInput.value = recurso;
                                        window.filterAll(recurso);
                                    }
                                };

                                window.toggleJsonPanel = function () {
                                    const content = document.getElementById('json-panel-content');
                                    const chevron = document.getElementById('panel-chevron');
                                    const indicator = document.getElementById('json-indicator');

                                    if (content.style.display === 'none') {
                                        content.style.display = 'block';
                                        chevron.innerHTML = '▲';
                                        indicator.innerText = '(Click to collapse)';
                                        document.getElementById('json-input').focus();
                                    } else {
                                        content.style.display = 'none';
                                        chevron.innerHTML = '▼';
                                        indicator.innerText = '(Click to expand)';
                                    }
                                };

                                window.toggleLegend = function () {
                                    const legend = document.getElementById('status-legend');
                                    legend.style.display = legend.style.display === 'none' ? 'block' : 'none';
                                };

                                window.filterGace = function (query) {
                                    const q = query.toLowerCase();
                                    console.log('Filtering GACE for:', q);
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        const rec = el.dataset.recurso || '';
                                        const desc = el.dataset.descricao || '';
                                        const txt = (rec + ' ' + desc + ' ' + el.innerText).toLowerCase();

                                        if (q === '' || txt.includes(q)) {
                                            el.style.display = '';
                                        } else {
                                            el.style.display = 'none';
                                        }
                                    });
                                };

                                // Global filter across all 3 panels - supports multiple terms (comma/semicolon separated)
                                window.filterAll = function (query) {
                                    const terms = query.toLowerCase().split(/[,;]/).map(t => t.trim()).filter(t => t.length > 0);
                                    const profileCodes = window.currentProfileCodes;
                                    const profileMode = document.getElementById('profile-view-mode') ? document.getElementById('profile-view-mode').value : 'highlight';

                                    const matchesAny = (txt) => {
                                        if (terms.length === 0) return true;
                                        return terms.some(term => txt.includes(term));
                                    };

                                    const isAllowedByProfile = (code) => {
                                        if (!profileCodes) return true;
                                        return profileCodes.includes(code);
                                    };

                                    const processEl = (el) => {
                                        const rec = el.dataset.recurso || '';
                                        const desc = el.dataset.descricao || el.dataset.label || '';
                                        const active = el.dataset.active;
                                        const txt = (rec + ' ' + desc + ' ' + el.innerText + ' ' + (active === 'false' ? 'inactive inativo' : '')).toLowerCase();

                                        const textMatch = matchesAny(txt);
                                        const profileMatch = isAllowedByProfile(rec);

                                        let visible = textMatch;
                                        if (profileCodes && profileMode === 'filter') {
                                            visible = visible && profileMatch;
                                        }

                                        el.style.display = visible ? '' : 'none';

                                        // Add highlight/exclusion classes if visible
                                        el.classList.remove('profile-highlight', 'profile-excluded');
                                        if (visible && profileCodes) {
                                            if (profileMatch) {
                                                el.classList.add('profile-highlight');
                                            } else if (profileMode === 'highlight') {
                                                el.classList.add('profile-excluded');
                                            }
                                        }

                                        return visible;
                                    };

                                    // 1. Filter JSON Input pool
                                    document.querySelectorAll('#json-pool .draggable-item').forEach(processEl);

                                    // 2. Filter GACE pool
                                    document.querySelectorAll('.gace-item').forEach(processEl);

                                    // 3. Filter GTIWMS tree items
                                    document.querySelectorAll('.tree-category').forEach(cat => {
                                        let visibleCount = 0;
                                        cat.querySelectorAll('.tree-item').forEach(item => {
                                            if (processEl(item)) visibleCount++;
                                        });
                                        cat.style.display = visibleCount > 0 || (terms.length === 0 && !profileCodes) ? '' : 'none';
                                    });
                                };

                                // Quick filters
                                window.filterInactiveGace = function () {
                                    document.getElementById('global-filter').value = '';
                                    // Show only GACE inactive items
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        el.style.display = el.dataset.active === 'false' ? '' : 'none';
                                    });
                                    // Also show inactive GACE items in JSON pool if any
                                    document.querySelectorAll('#json-pool .draggable-item').forEach(el => {
                                        el.style.display = el.dataset.gaceActive === 'false' ? '' : 'none';
                                    });
                                    document.querySelectorAll('.tree-category').forEach(cat => cat.style.display = 'none');
                                };

                                window.filterInactiveWms = function () {
                                    document.getElementById('global-filter').value = '';
                                    // Show only WMS inactive items
                                    document.querySelectorAll('.tree-category').forEach(cat => {
                                        let visible = 0;
                                        cat.querySelectorAll('.tree-item').forEach(item => {
                                            if (item.dataset.active === 'false') {
                                                item.style.display = '';
                                                visible++;
                                            } else {
                                                item.style.display = 'none';
                                            }
                                        });
                                        cat.style.display = visible > 0 ? '' : 'none';
                                    });
                                    document.querySelectorAll('.gace-item').forEach(el => el.style.display = 'none');
                                    document.querySelectorAll('#json-pool .draggable-item').forEach(el => {
                                        el.style.display = el.dataset.wmsActive === 'false' ? '' : 'none';
                                    });
                                };

                                window.filterGhostsGace = function () {
                                    document.getElementById('global-filter').value = '';
                                    // Fantasmas GACE: Só tem no GACE e NÃO tem no GTIWMS (Independente de ativo)

                                    // 1. JSON pool: Hide
                                    document.querySelectorAll('#json-pool .draggable-item').forEach(el => el.style.display = 'none');

                                    // 2. GACE column: Show if NOT in WMS
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        const isGhost = el.dataset.inWms === 'false';
                                        el.style.display = isGhost ? '' : 'none';
                                    });

                                    // 3. WMS column: Hide all
                                    document.querySelectorAll('.tree-category').forEach(cat => cat.style.display = 'none');
                                };

                                window.filterGhostsWms = function () {
                                    document.getElementById('global-filter').value = '';
                                    // Fantasmas WMS: Só tem no GTIWMS e NÃO tem no GACE (Independente de ativo)

                                    // 1. JSON pool: Hide
                                    document.querySelectorAll('#json-pool .draggable-item').forEach(el => el.style.display = 'none');

                                    // 2. GACE column: Hide
                                    document.querySelectorAll('.gace-item').forEach(el => el.style.display = 'none');

                                    // 3. WMS column: Show if NOT in Gace
                                    document.querySelectorAll('.tree-category').forEach(cat => {
                                        let visible = 0;
                                        cat.querySelectorAll('.tree-item').forEach(item => {
                                            const isGhost = item.dataset.inGace === 'false';
                                            if (isGhost) {
                                                item.style.display = '';
                                                visible++;
                                            } else {
                                                item.style.display = 'none';
                                            }
                                        });
                                        cat.style.display = visible > 0 ? '' : 'none';
                                    });
                                };

                                window.filterOnlyProblems = function () {
                                    document.getElementById('global-filter').value = '';
                                    // Show only elements that are NOT 'valid' (hide the OK ones)

                                    // 1. JSON pool
                                    document.querySelectorAll('#json-pool .draggable-item').forEach(el => {
                                        el.style.display = (el.dataset.status === 'valid') ? 'none' : '';
                                    });

                                    // 2. GACE column
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        el.style.display = (el.dataset.status === 'valid') ? 'none' : '';
                                    });

                                    // 3. WMS column
                                    document.querySelectorAll('.tree-category').forEach(cat => {
                                        let visible = 0;
                                        cat.querySelectorAll('.tree-item').forEach(item => {
                                            const isProblem = item.dataset.status !== 'valid';
                                            if (isProblem) {
                                                item.style.display = '';
                                                visible++;
                                            } else {
                                                item.style.display = 'none';
                                            }
                                        });
                                        cat.style.display = visible > 0 ? '' : 'none';
                                    });
                                };

                                window.filterMissingUniqueProfile = function () {
                                    document.getElementById('global-filter').value = '';
                                    // Show only elements that do NOT have unique profile (data-has-unique-profile === 'false')

                                    // 1. JSON pool
                                    document.querySelectorAll('#json-pool .draggable-item').forEach(el => {
                                        el.style.display = (el.dataset.hasUniqueProfile === 'false') ? '' : 'none';
                                    });

                                    // 2. GACE column
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        el.style.display = (el.dataset.hasUniqueProfile === 'false') ? '' : 'none';
                                    });

                                    // 3. WMS column
                                    document.querySelectorAll('.tree-category').forEach(cat => {
                                        let visible = 0;
                                        cat.querySelectorAll('.tree-item').forEach(item => {
                                            if (item.dataset.hasUniqueProfile === 'false') {
                                                item.style.display = '';
                                                visible++;
                                            } else {
                                                item.style.display = 'none';
                                            }
                                        });
                                        cat.style.display = visible > 0 ? '' : 'none';
                                    });
                                };

                                window.clearFilters = function () {
                                    document.getElementById('global-filter').value = '';
                                    filterAll('');
                                };

                                window.loadFromInput = function () {
                                    const val = document.getElementById('json-input').value;
                                    if (!val) return alert('Please paste JSON first');

                                    const btn = document.querySelector('button[onclick="loadFromInput()"]');
                                    if (btn) {
                                        btn.innerText = 'Validating...';
                                        btn.disabled = true;
                                    }

                                    // Reset Styles
                                    document.querySelectorAll('.gace-item, .tree-item').forEach(el => {
                                        el.style.border = '';
                                        el.style.background = '';
                                        el.style.borderBottom = '';
                                        const icon = el.querySelector('.validation-icon');
                                        if (icon) icon.remove();
                                    });

                                    fetch('{{ route("editor.validate") }}', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: JSON.stringify({ json: val })
                                    })
                                        .then(r => r.json())
                                        .then(data => {
                                            const pool = document.getElementById('json-pool');
                                            pool.innerHTML = '';

                                            data.forEach(r => {
                                                const el = document.createElement('div');
                                                el.className = 'draggable-item';
                                                el.draggable = true;
                                                el.ondragstart = window.drag;
                                                el.dataset.recurso = r.recurso;
                                                el.dataset.descricao = r.descricao;
                                                el.dataset.inGace = r.in_gace;
                                                el.dataset.gaceActive = r.gace_active;
                                                el.dataset.inWms = r.in_wms;
                                                el.dataset.wmsActive = r.wms_active;
                                                el.dataset.status = r.status;
                                                el.dataset.hasUniqueProfile = r.has_unique_profile ? 'true' : 'false';

                                                let border = '#e2e8f0';
                                                let bg = '#f8fafc';
                                                let statusIcon = '';
                                                let borderStyle = 'solid';

                                                if (r.status === 'error') {
                                                    border = '#ef4444';
                                                    bg = '#fef2f2';
                                                    statusIcon = '<span title="' + r.error_msg + '" style="color:#ef4444; font-size:1.2em;">🚫</span>';
                                                } else if (r.status === 'warning') {
                                                    border = '#f59e0b';
                                                    bg = '#fffbeb';
                                                    statusIcon = '<span title="' + r.error_msg + '" style="color:#f59e0b; font-size:1.2em;">⚠️</span>';
                                                } else if (r.status === 'missing_in_json') {
                                                    border = '#d8b4fe';
                                                    bg = '#faf5ff';
                                                    borderStyle = 'dashed';
                                                    statusIcon = '<span title="' + r.error_msg + '" style="color:#a855f7; font-size:1.2em;">👻</span>';
                                                } else {
                                                    border = '#22c55e';
                                                    bg = '#f0fdf4';
                                                    statusIcon = '<span style="color:#22c55e; font-size:1.2em;">✅</span>';
                                                }

                                                window.highlightMatch(r.recurso, { border, bg, icon: statusIcon, borderStyle, presence: r.presence, category: r.wms_categoria, hasUniqueProfile: r.has_unique_profile });

                                                el.className = 'draggable-item';
                                                el.style.cssText = `background: ${bg}; border: 2px ${borderStyle} ${border}; position: relative;`;

                                                const presenceBadges = r.presence || '';
                                                const presenceHtml = presenceBadges ? `<div class="presence-row" style="font-size:0.62rem; margin-top:4px; padding-top:3px; border-top:1px solid #f1f5f9; display:flex; gap:4px; flex-wrap:wrap;">${presenceBadges}</div>` : '';
                                                const catHtml = r.wms_categoria ? `<div class="category-badge" style="font-size:0.62rem; color:#0891b2; font-weight:bold; margin-top:2px;">📁 ${r.wms_categoria}</div>` : '';
                                                const errorHtml = r.error_msg ? `<div class="status-msg" style="font-size:0.6rem; color:#dc2626; margin-top:2px; font-weight:bold;">${r.error_msg}</div>` : '';

                                                el.innerHTML = `
                                                                                                                                                                                                <div style="position: absolute; top: 5px; right: 5px; display: flex; gap: 4px;">
                                                                                                                                                                    <button onclick="filterByRecurso('${r.recurso}')" 
                                                                                                                                                                        style="background: none; border: none; cursor: pointer; font-size: 0.8rem; opacity: 0.5; padding: 2px;" 
                                                                                                                                                                        title="Filtrar por este recurso">🔍</button>
                                                                                                                                                                    <button onclick="openResourceOptions('${r.recurso}')" 
                                                                                                                                                                        style="background: none; border: none; cursor: pointer; font-size: 0.8rem; opacity: 0.6; padding: 2px;" 
                                                                                                                                                                        title="Opções">⚙️</button>
                                                                                                                                                                </div>

                                                                                                                                                                                                <div class="item-head" style="display:flex; align-items:center; gap:4px;">
                                                                                                                                                                                                    <span style="font-weight:700;">${r.recurso}</span>
                                                                                                                                                                                                    ${!r.has_unique_profile ? '<span style="font-size:0.8rem; margin-left:4px;" title="Sem perfil único (exclusivo)...">🚩</span>' : ''}
                                                                                                                                                                                                    <span class="validation-icon" style="margin-left:auto; margin-right: 20px;">${statusIcon}</span>
                                                                                                                                                                                                </div>
                                                                                                                                                                                                <div class="item-sub">${r.desc || r.descricao || r.recurso}</div>
                                                                                                                                                                                                ${catHtml}
                                                                                                                                                                                                ${presenceHtml}
                                                                                                                                                                                                ${errorHtml}
                                                                                                                                                                                            `;
                                                pool.appendChild(el);
                                            });
                                            window.showPresenceBadges();
                                        })
                                        .catch(e => alert('Validation Failed: ' + e))
                                        .finally(() => {
                                            if (btn) {
                                                btn.innerText = 'Load JSON';
                                                btn.disabled = false;
                                            }
                                        });
                                };

                                window.allowDrop = function (ev) {
                                    ev.preventDefault();
                                    ev.target.classList.add('drag-over');
                                };

                                window.drag = function (ev) {
                                    currentDrag = ev.target;
                                    ev.dataTransfer.setData("text", "payload");
                                };

                                window.drop = function (ev) {
                                    ev.preventDefault();
                                    ev.target.classList.remove('drag-over');

                                    if (ev.target.classList.contains('drop-target')) {
                                        const catId = ev.target.dataset.catId;
                                        const container = document.getElementById('cat-items-' + catId);

                                        if (currentDrag) {
                                            const newItem = document.createElement('div');
                                            newItem.className = 'tree-item new-item';
                                            newItem.style.background = '#ecfdf5';

                                            const rec = currentDrag.dataset.recurso;
                                            const desc = currentDrag.dataset.descricao;

                                            newItem.innerHTML = `<span>📄 ${desc}</span> <span class="item-sub" style="margin-left:auto;">${rec}</span>`;
                                            newItem.dataset.recurso = rec;
                                            newItem.dataset.descricao = desc;

                                            container.appendChild(newItem);
                                        }
                                    }
                                };

                                document.addEventListener('dragleave', e => {
                                    if (e.target.classList.contains('drop-target')) e.target.classList.remove('drag-over');
                                });

                                window.generate = function () {
                                    const structure = [];
                                    document.querySelectorAll('.tree-category').forEach(catDiv => {
                                        const dropTarget = catDiv.querySelector('.drop-target');
                                        if (!dropTarget) return;

                                        const catId = dropTarget.dataset.catId;
                                        const items = [];
                                        catDiv.querySelectorAll('.tree-item').forEach(item => {
                                            let rec = item.dataset.recurso;
                                            // Fallback if no dataset (legacy items)
                                            if (!rec && item.querySelector('.item-sub')) {
                                                rec = item.querySelector('.item-sub').innerText;
                                            }

                                            let desc = item.dataset.descricao;
                                            if (!desc && item.querySelector('span:first-child')) {
                                                desc = item.querySelector('span:first-child').innerText.replace('📄 ', '');
                                            }

                                            if (rec) {
                                                items.push({ recurso: rec, descricao: desc });
                                            }
                                        });

                                        if (items.length) structure.push({ id: catId, items: items });
                                    });

                                    fetch('{{ route("editor.generate") }}', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: JSON.stringify({ structure: structure })
                                    })
                                        .then(r => r.json())
                                        .then(d => {
                                            document.getElementById('out-json').value = d.json;
                                            document.getElementById('out-sql').value = d.sql;
                                            document.getElementById('output-modal').style.display = 'flex';
                                        });
                                };

                                window.closeModal = function () {
                                    document.getElementById('output-modal').style.display = 'none';
                                };
                                window.openCreateModal = function () {
                                    document.getElementById('create-modal').style.display = 'flex';
                                };

                                window.toggleCreateResourceProfileFields = function() {
                                const chk = document.getElementById('isolated-profile');
                                const fields = document.getElementById('create-res-profile-fields');
                                if(chk.checked) {
                                    fields.style.display = 'block';
                                } else {
                                    fields.style.display = 'none';
                                }
                            };

                            window.openCreateModal = function () {
                                document.getElementById('create-modal').style.display = 'flex';

                                // Reset fields
                                document.getElementById('new-res-code').value = '';
                                document.getElementById('new-res-desc').value = '';
                                document.getElementById('isolated-profile').checked = true;
                                document.getElementById('create-res-profile-fields').style.display = 'block';

                                // Clear profile specific fields (will be auto-filled on type? No, user fills manually or we can default on blur of resource code)
                                document.getElementById('new-res-perf-id').value = '';
                                document.getElementById('new-res-perf-name').value = '';
                                document.getElementById('new-res-perf-desc').value = '';
                            };

                            // Auto-fill profile fields when Resource Code changes, if they are empty
                            document.getElementById('new-res-code').addEventListener('input', function(e) {
                                const code = e.target.value;
                                if(!code) return;

                                const pId = 'ACESSO_' + code.toUpperCase();

                                const idField = document.getElementById('new-res-perf-id');
                                const nameField = document.getElementById('new-res-perf-name');
                                const descField = document.getElementById('new-res-perf-desc');

                                // Only autofill if empty or matches previous auto-fill pattern
                                // Simpler: just set it if the user hasn't heavily modified it? 
                                // Let's just set it for convenience, user can edit.
                                // Check if current value implies manual edit... hard to guess.
                                // Just set it if length is small or starts with ACESSO_

                                // Better UX: Only update if it looks like the default we generated
                                // or if it is empty.
                                 if(!idField.value || idField.value.startsWith('ACESSO_')) {
                                     idField.value = pId;
                                 }
                                 if(!nameField.value || nameField.value.startsWith('ACESSO_')) {
                                     nameField.value = pId;
                                 }
                                 if(!descField.value) {
                                     descField.value = 'Acesso ao recurso ' + code;
                                 }
                            });

                            window.closeCreateModal = function () {
                                document.getElementById('create-modal').style.display = 'none';
                            };



                            // Add Resource to JSON
                            window.addResourceToJson = function() {
                                const code = document.getElementById('new-res-code').value;
                                const desc = document.getElementById('new-res-desc').value;

                                if (!code) return alert('Resource Code is required');

                                try {
                                    let val = document.getElementById('json-input').value;
                                     let json;
                                    try {
                                         json = val ? JSON.parse(val) : { versao: 0, recursos: [], perfis: [] };
                                    } catch(e) {
                                         json = { versao: 0, recursos: [], perfis: [] };
                                    }

                                    if(Array.isArray(json)) {
                                        // Convert if needed, but here we are adding to recursos
                                        // If it is an array, it IS the recursos array usually
                                        // But to be safe and support profiles:
                                         json = { versao: 1, recursos: json, perfis: [] };
                                    }

                                    if(!json.recursos) json.recursos = [];

                                    // Check if exists
                                    if(json.recursos.find(r => r.recurso === code)) {
                                        return alert('Resource already exists in JSON');
                                    }

                                    json.recursos.push({
                                        recurso: code,
                                        descricao: desc || "🔍", // Default icon if empty as per request example? Or just desc. User said "descricao": "🔍" in check
                                        permissoes: [
                                            { acao: "*", descricao: "Acesso completo" }
                                        ]
                                    });

                                    const isolated = document.getElementById('isolated-profile').checked;
                                    if(isolated) {
                                        const pId = document.getElementById('new-res-perf-id').value;
                                        const pName = document.getElementById('new-res-perf-name').value;
                                        const pDesc = document.getElementById('new-res-perf-desc').value;

                                        if(!pId || !pName) return alert('Please fill Profile ID and Name for the isolated profile.');

                                        if(!json.perfis) json.perfis = [];

                                         if (!json.perfis.find(p => (p.perfil || '').toLowerCase() === pId.toLowerCase() || (p.nome || '').toLowerCase() === pName.toLowerCase())) {
                                            const perms = {};
                                            perms[code] = ["*"];
                                            json.perfis.push({
                                                perfil: pId,
                                                nome: pName,
                                                descricao: pDesc,
                                                permissoes: perms
                                            });
                                        } else {
                                             alert('Warning: Profile with this ID/Name already exists. Resource added, but profile not recreated.');
                                        }
                                    }

                                    // We are NOT handling "Add to Existing Profiles" select box here for JSON yet 
                                    // unless we want to map those IDs back to JSON profile names? 
                                    // The select list uses DB IDs. We can't easily map DB ID to JSON Profile Name 
                                    // unless we match by name. 
                                    // For now, let's just do the basics requested: Resource + desc. 

                                    document.getElementById('json-input').value = JSON.stringify(json, null, 2);
                                    window.closeCreateModal();
                                    window.loadFromInput();

                                     // Clear inputs
                                    document.getElementById('new-res-code').value = '';
                                    document.getElementById('new-res-desc').value = '';

                                } catch(e) {
                                    alert('Error updating JSON: ' + e.message);
                                }
                            };          

                                window.submitCreateResource = function () {
                                    const code = document.getElementById('new-res-code').value;
                                    const desc = document.getElementById('new-res-desc').value;
                                    const isolated = document.getElementById('isolated-profile').checked;
                                    const selectedProfiles = Array.from(document.getElementById('profile-select').selectedOptions).map(opt => opt.value);

                                    if (!code) return alert('Resource Code is required');

                                    const btn = document.querySelector('button[onclick="submitCreateResource()"]');
                                    let originalText = 'Generate SQL';
                                    if (btn) {
                                        originalText = btn.innerText;
                                        btn.innerText = 'Processing...';
                                        btn.disabled = true;
                                    }

                                    fetch('{{ route("editor.create_resource") }}', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: JSON.stringify({
                                            resource_name: code,
                                            resource_desc: desc,
                                            isolated: isolated,
                                            profiles: selectedProfiles
                                        })
                                    })
                                        .then(r => r.json())
                                        .then(d => {
                                            window.closeCreateModal();
                                            document.getElementById('created-sql').value = d.sql;
                                            document.getElementById('sql-modal').style.display = 'flex';
                                            document.getElementById('new-res-code').value = '';
                                            document.getElementById('new-res-desc').value = '';
                                        })
                                        .catch(err => alert('Error: ' + err))
                                        .finally(() => {
                                            if (btn) {
                                                btn.innerText = originalText;
                                                btn.disabled = false;
                                            }
                                        });
                                };

                                window.highlightMatch = function (recursoCode, styleData) {
                                    // Helper to clean and append status elements
                                    const updateEl = (el) => {
                                        if (!el) return;

                                        // Sync basic styles
                                        el.style.border = styleData.borderStyle ? `2px ${styleData.borderStyle} ${styleData.border}` : `2px solid ${styleData.border}`;
                                        el.style.background = styleData.bg;

                                        // 1. Clear and Add Validation Icon
                                        let iconSpan = el.querySelector('.validation-icon');
                                        if (!iconSpan) {
                                            iconSpan = document.createElement('span');
                                            iconSpan.className = 'validation-icon';
                                            iconSpan.style.position = 'absolute';
                                            iconSpan.style.top = '5px';
                                            el.appendChild(iconSpan);
                                        }
                                        iconSpan.style.right = '90px'; // Update position (moved further left to avoid overlap)
                                        iconSpan.innerHTML = styleData.icon || '';

                                        // 1.2 Inject Options Button
                                        let btnGroup = el.querySelector('.item-actions');
                                        if (!btnGroup) {
                                            btnGroup = document.createElement('div');
                                            btnGroup.className = 'item-actions';
                                            btnGroup.style.position = 'absolute';
                                            btnGroup.style.top = '5px';
                                            btnGroup.style.right = '5px';
                                            btnGroup.style.display = 'flex';
                                            btnGroup.style.gap = '4px';
                                            el.appendChild(btnGroup);

                                            // 1. Move existing Search button if present? 
                                            // Actually highlightMatch runs on clean elements usually or updates them.
                                            // The search button is usually in the HTML.
                                        }

                                        // Check if we need to add the buttons (if not present)
                                        // Note: GACE items have search button in HTML. WMS items might not or it's different.
                                        // However, simpler approach: Just prepend/append to the right top corner.

                                        // Let's brute force ensure the options button exists
                                        let optBtn = btnGroup.querySelector('.opt-btn');
                                        if (!optBtn) {
                                            optBtn = document.createElement('button');
                                            optBtn.className = 'opt-btn';
                                            optBtn.innerText = '⚙️';
                                            optBtn.title = 'Opções / Importar';
                                            optBtn.style.background = 'none';
                                            optBtn.style.border = 'none';
                                            optBtn.style.cursor = 'pointer';
                                            optBtn.style.fontSize = '0.8rem';
                                            optBtn.style.opacity = '0.6';
                                            optBtn.style.padding = '2px';
                                            optBtn.onclick = function (e) { e.stopPropagation(); window.openResourceOptions(recursoCode); };
                                            btnGroup.appendChild(optBtn);
                                        }

                                        // Ensure Search button exists too (for consistency)
                                        let searchBtn = btnGroup.querySelector('.search-btn');
                                        if (!searchBtn) {
                                            searchBtn = document.createElement('button');
                                            searchBtn.className = 'search-btn';
                                            searchBtn.innerText = '🔍';
                                            searchBtn.title = 'Filtrar';
                                            searchBtn.style.background = 'none';
                                            searchBtn.style.border = 'none';
                                            searchBtn.style.cursor = 'pointer';
                                            searchBtn.style.fontSize = '0.8rem';
                                            searchBtn.style.opacity = '0.5';
                                            searchBtn.style.padding = '2px';
                                            searchBtn.onclick = function (e) { e.stopPropagation(); window.filterByRecurso(recursoCode); };
                                            btnGroup.prepend(searchBtn); // Search usually first
                                        }

                                        // 1.5. Handle Unique Profile Flag
                                        if (styleData.hasOwnProperty('hasUniqueProfile')) {
                                            const head = el.querySelector('.item-head');
                                            if (head) {
                                                let flag = head.querySelector('.unique-flag');
                                                if (!styleData.hasUniqueProfile) {
                                                    if (!flag) {
                                                        flag = document.createElement('span');
                                                        flag.className = 'unique-flag';
                                                        flag.style.cssText = 'font-size:0.8rem; margin-left:4px;';
                                                        flag.title = 'Sem perfil único ACESSO_...';
                                                        flag.innerText = '🚩';
                                                        // Insert after the first span (code)
                                                        const codeSpan = head.querySelector('span:first-child');
                                                        if (codeSpan) codeSpan.after(flag);
                                                    }
                                                } else if (flag) {
                                                    flag.remove();
                                                }
                                            }
                                            el.dataset.hasUniqueProfile = styleData.hasUniqueProfile ? 'true' : 'false';
                                        }

                                        // 2. Clear and Add Category Badge
                                        const oldCat = el.querySelector('.category-badge');
                                        if (oldCat) oldCat.remove();
                                        if (styleData.category) {
                                            const badge = document.createElement('div');
                                            badge.className = 'category-badge';
                                            badge.style.fontSize = '0.62rem';
                                            badge.style.color = '#0891b2';
                                            badge.style.fontWeight = 'bold';
                                            badge.style.marginTop = '2px';
                                            badge.innerText = '📁 ' + styleData.category;
                                            el.appendChild(badge);
                                        }

                                        // 3. Clear and Add Presence Row
                                        const oldPresence = el.querySelector('.presence-row');
                                        if (oldPresence) oldPresence.remove();
                                        if (styleData.presence) {
                                            const row = document.createElement('div');
                                            row.className = 'presence-row';
                                            row.style.fontSize = '0.62rem';
                                            row.style.marginTop = '4px';
                                            row.style.paddingTop = '3px';
                                            row.style.borderTop = '1px solid #f1f5f9';
                                            row.style.display = 'flex';
                                            row.style.gap = '4px';
                                            row.style.flexWrap = 'wrap';
                                            row.innerHTML = styleData.presence;
                                            el.appendChild(row);
                                        }

                                        // 4. Clear and Add Error Msg
                                        const oldMsg = el.querySelector('.status-msg');
                                        if (oldMsg) oldMsg.remove();
                                        if (styleData.msg) {
                                            const msgDiv = document.createElement('div');
                                            msgDiv.className = 'status-msg';
                                            msgDiv.style.fontSize = '0.6rem';
                                            msgDiv.style.fontWeight = 'bold';
                                            msgDiv.style.marginTop = '2px';
                                            msgDiv.style.color = '#dc2626';
                                            msgDiv.innerText = styleData.msg;
                                            el.appendChild(msgDiv);
                                        }
                                    };

                                    updateEl(document.querySelector(`.gace-item[data-recurso="${recursoCode}"]`));
                                    document.querySelectorAll(`.tree-item[data-recurso="${recursoCode}"]`).forEach(updateEl);
                                };

                                window.checkInitialConsistency = function () {
                                    fetch('{{ route("editor.consistency") }}', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: JSON.stringify({})
                                    })
                                        .then(r => r.json())
                                        .then(data => {
                                            data.forEach(r => {
                                                let border = '#e2e8f0';
                                                let bg = '#f8fafc';
                                                let statusIcon = '';
                                                let borderStyle = 'solid';

                                                if (r.status === 'error') {
                                                    border = '#ef4444';
                                                    bg = '#fef2f2';
                                                    statusIcon = '🚫';
                                                } else if (r.status === 'warning') {
                                                    border = '#f59e0b';
                                                    bg = '#fffbeb';
                                                    statusIcon = '⚠️';
                                                }

                                                window.highlightMatch(r.recurso, {
                                                    border,
                                                    bg,
                                                    icon: statusIcon,
                                                    borderStyle,
                                                    msg: r.error_msg // Pass message to be displayed
                                                });
                                            });
                                        })
                                        .catch(console.error);
                                };

                                // Run on load
                                // Show presence badges on all cards
                                window.showPresenceBadges = function () {
                                    const gaceMap = {};
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const active = el.dataset.active === 'true';
                                        if (code) {
                                            gaceMap[code] = {
                                                active: active,
                                                hasUnique: el.dataset.hasUniqueProfile === 'true'
                                            };
                                        }
                                    });

                                    const wmsMap = {};
                                    document.querySelectorAll('.tree-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const active = el.dataset.active === 'true';
                                        const cat = el.dataset.category;
                                        if (code) wmsMap[code] = { active, cat };
                                    });

                                    // Check what's in JSON input right now (optional)
                                    const jsonCodes = new Set();
                                    try {
                                        const val = document.getElementById('json-input').value;
                                        if (val) {
                                            const parsed = JSON.parse(val);
                                            const items = Array.isArray(parsed) ? parsed : (parsed.recursos || []);
                                            items.forEach(i => jsonCodes.add(i.recurso || i.codigo));
                                        }
                                    } catch (e) { }

                                    // Update GACE items
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const inJson = jsonCodes.has(code);
                                        const gaceActive = el.dataset.active === 'true';
                                        const inWms = wmsMap.hasOwnProperty(code);
                                        const wmsActive = inWms ? wmsMap[code].active : false;
                                        const wmsCat = inWms ? wmsMap[code].cat : null;
                                        const hasUnique = el.dataset.hasUniqueProfile === 'true';

                                        const presence = [];
                                        presence.push(inJson ? '✅ JSON' : '❌ JSON');
                                        presence.push(gaceActive ? '✅ GACE' : '⚠️ GACE (Inativo)');
                                        presence.push(inWms ? (wmsActive ? '✅ WMS' : '⚠️ WMS (Inativo)') : '❌ WMS');

                                        let border = '#f59e0b';
                                        let icon = '⚠️';
                                        let status = 'problem';

                                        if (inJson && gaceActive && inWms && wmsActive) {
                                            border = '#22c55e'; icon = '✅'; status = 'valid';
                                        }
                                        else if (gaceActive && inWms && wmsActive) { border = '#94a3b8'; icon = ''; status = 'valid'; } // Consistent in DBs but not in JSON is also "ok" for DB view, but maybe not?
                                        // Actually, if it's not in JSON but active in GACE/WMS, it's a "missing in JSON" problem (Rule 2/3)
                                        // Let's stick to: if it shouldn't be touched/fixed, it's valid.

                                        if (gaceActive && inWms && wmsActive && !inJson) { status = 'problem'; } // Ghost rule

                                        el.dataset.status = status;

                                        window.highlightMatch(code, {
                                            presence: presence.join(' | '), border, bg: '#f8fafc', icon, category: wmsCat
                                        });
                                    });

                                    // Update WMS items
                                    document.querySelectorAll('.tree-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const inJson = jsonCodes.has(code);
                                        const inGace = gaceMap.hasOwnProperty(code);

                                        const gaceData = inGace ? gaceMap[code] : null;
                                        const gaceActive = gaceData ? gaceData.active : false;
                                        const hasUnique = gaceData ? gaceData.hasUnique : true;

                                        const wmsActive = el.dataset.active === 'true';
                                        const wmsCat = el.dataset.category;

                                        const presence = [];
                                        presence.push(inJson ? '✅ JSON' : '❌ JSON');
                                        presence.push(inGace ? (gaceActive ? '✅ GACE' : '⚠️ GACE (Inativo)') : '❌ GACE');
                                        presence.push(wmsActive ? '✅ WMS' : '⚠️ WMS (Inativo)');

                                        let border = '#f59e0b';
                                        let icon = '⚠️';
                                        let status = 'problem';

                                        if (inJson && gaceActive && inGace && wmsActive) {
                                            border = '#22c55e'; icon = '✅'; status = 'valid';
                                        }
                                        else if (gaceActive && inGace && wmsActive) { border = '#94a3b8'; icon = ''; status = 'valid'; }

                                        if (wmsActive && inGace && gaceActive && !inJson) { status = 'problem'; }

                                        el.dataset.status = status;

                                        window.highlightMatch(code, {
                                            presence: presence.join(' | '), border, bg: '#f8fafc', icon, category: wmsCat, hasUniqueProfile: hasUnique
                                        });
                                    });
                                };

                                window.syncStatusMeta = function () {
                                    const gaceMap = {};
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const active = el.dataset.active === 'true';
                                        if (code) {
                                            gaceMap[code] = {
                                                active: active,
                                                hasUnique: el.dataset.hasUniqueProfile
                                            };
                                        }
                                    });

                                    const wmsMap = {};
                                    document.querySelectorAll('.tree-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const active = el.dataset.active === 'true';
                                        if (code) wmsMap[code] = active;
                                    });

                                    // Apply to GACE Column items
                                    document.querySelectorAll('.gace-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const inWms = wmsMap.hasOwnProperty(code);
                                        el.dataset.inWms = inWms;
                                        el.dataset.wmsActive = inWms ? wmsMap[code] : false;
                                    });

                                    // Apply to WMS Column items
                                    document.querySelectorAll('.tree-item').forEach(el => {
                                        const code = el.dataset.recurso;
                                        const inGace = gaceMap.hasOwnProperty(code);
                                        el.dataset.inGace = inGace;
                                        el.dataset.gaceActive = inGace ? gaceMap[code].active : false;
                                        el.dataset.hasUniqueProfile = inGace ? gaceMap[code].hasUnique : 'true';
                                    });
                                };

                                // Profile Selection Logic
                                window.currentProfileCodes = null;

                                window.loadProfile = function (profileId) {
                                    if (!profileId) {
                                        window.currentProfileCodes = null;
                                        window.applyProfileView();
                                        return;
                                    }

                                    fetch(`/editor/profile/${profileId}/permissions`)
                                        .then(r => r.json())
                                        .then(codes => {
                                            window.currentProfileCodes = Array.isArray(codes) ? codes : [];
                                            window.applyProfileView();
                                        })
                                        .catch(err => {
                                            console.error('Error fetching profile permissions:', err);
                                            alert('Erro ao carregar permissões do perfil.');
                                        });
                                };

                                window.filterProfileOptions = function () {
                                    const types = document.getElementsByName('p-type');
                                    let type = 'all';
                                    for (let t of types) { if (t.checked) type = t.value; }

                                    const select = document.getElementById('profile-selector');
                                    const options = select.querySelectorAll('option');

                                    options.forEach(opt => {
                                        if (opt.value === "") return; // Skip placeholder

                                        const count = parseInt(opt.getAttribute('data-count'));
                                        let show = true;

                                        if (type === 'unique') {
                                            show = count === 1;
                                        } else if (type === 'multi') {
                                            show = count > 1;
                                        }

                                        opt.style.display = show ? '' : 'none';
                                    });

                                    // Reset selection if hidden
                                    const selected = select.options[select.selectedIndex];
                                    if (selected && selected.style.display === 'none') {
                                        select.value = "";
                                        window.loadProfile("");
                                    }
                                };

                                window.openMissingProfileModal = function () {
                                    const m = document.getElementById('missing-profile-modal');
                                    if (m) {
                                        m.style.display = 'flex';
                                        m.onclick = function (e) {
                                            if (e.target === m) window.closeMissingProfileModal();
                                        };
                                    }
                                };

                                window.closeMissingProfileModal = function () {
                                    const m = document.getElementById('missing-profile-modal');
                                    if (m) m.style.display = 'none';
                                };

                                window.applyProfileView = function () {
                                    const query = document.getElementById('global-filter') ? document.getElementById('global-filter').value : '';
                                    window.filterAll(query);
                                };

                                window.resetEditor = function () {
                                    if (!confirm('Deseja realmente limpar tudo?')) return;

                                    // 1. Clear Input
                                    const input = document.getElementById('json-input');
                                    if (input) input.value = '';

                                    // 2. Clear JSON Pool
                                    const pool = document.getElementById('json-pool');
                                    if (pool) pool.innerHTML = '';

                                    // 3. Clear Filters
                                    const filterInput = document.getElementById('global-filter');
                                    if (filterInput) filterInput.value = '';

                                    // 4. Reset Profile
                                    const profSel = document.getElementById('profile-selector');
                                    if (profSel) profSel.value = '';
                                    const modeSel = document.getElementById('profile-view-mode');
                                    if (modeSel) modeSel.value = 'highlight';
                                    window.currentProfileCodes = null;

                                    filterAll('');

                                    // 4. Reset All Styles and Statuses on Cards
                                    const allItems = document.querySelectorAll('.gace-item, .tree-item');
                                    allItems.forEach(el => {
                                        el.style.border = '';
                                        el.style.background = '';
                                        el.classList.remove('profile-excluded', 'profile-highlight');
                                        const icon = el.querySelector('.validation-icon');
                                        if (icon) icon.innerHTML = '';
                                        const presence = el.querySelector('.presence-row');
                                        if (presence) presence.remove();
                                        const category = el.querySelector('.category-badge');
                                        if (category) category.remove();
                                        const msg = el.querySelector('.status-msg');
                                        if (msg) msg.remove();

                                        // Reset metadata
                                        el.dataset.status = '';
                                        el.style.display = 'block';
                                    });

                                    // 5. Restore baseline
                                    window.syncStatusMeta();
                                    window.checkInitialConsistency();
                                    window.showPresenceBadges();

                                    alert('Editor resetado com sucesso.');
                                };

                                // Fix Database Modal Functions
                                window.openFixDatabaseModal = function () {
                                    // Get JSON codes from loaded items
                                    const jsonPool = document.getElementById('json-pool');
                                    const jsonItems = jsonPool.querySelectorAll('.draggable-item');

                                    if (jsonItems.length === 0) {
                                        alert('Por favor, carregue um JSON primeiro usando o painel "Source JSON Input".');
                                        return;
                                    }

                                    const jsonCodes = [];
                                    jsonItems.forEach(item => {
                                        const code = item.dataset.recurso;
                                        if (code && item.dataset.status !== 'missing_in_json') {
                                            jsonCodes.push(code);
                                        }
                                    });

                                    if (jsonCodes.length === 0) {
                                        alert('Nenhum recurso válido encontrado no JSON carregado.');
                                        return;
                                    }

                                    document.getElementById('fix-database-modal').style.display = 'flex';
                                    document.getElementById('fix-database-content').innerHTML = '<p style="text-align:center; color:#64748b;">⏳ Carregando...</p>';

                                    fetch('{{ route("editor.fix_database") }}', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: JSON.stringify({ json_codes: jsonCodes })
                                    })
                                        .then(r => r.json())
                                        .then(data => {
                                            if (data.error) {
                                                document.getElementById('fix-database-content').innerHTML = `<p style="color:#ef4444;">Erro: ${data.error}</p>`;
                                                return;
                                            }
                                            renderFixDatabaseQueries(data);
                                        })
                                        .catch(err => {
                                            document.getElementById('fix-database-content').innerHTML = `<p style="color:#ef4444;">Erro ao carregar: ${err}</p>`;
                                        });
                                };

                                window.closeFixDatabaseModal = function () {
                                    document.getElementById('fix-database-modal').style.display = 'none';
                                };

                                // Delete WMS Modal Functions
                                window.openDeleteWmsModal = function () {
                                    document.getElementById('delete-wms-modal').style.display = 'flex';
                                    document.getElementById('delete-wms-content').innerHTML = '<p style="text-align:center; color:#64748b;">⏳ Carregando...</p>';

                                    fetch('{{ route("editor.delete_wms") }}', {
                                        method: 'POST',
                                        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' },
                                        body: JSON.stringify({})
                                    })
                                        .then(r => r.json())
                                        .then(data => {
                                            if (data.error) {
                                                document.getElementById('delete-wms-content').innerHTML = `<p style="color:#ef4444;">Erro: ${data.error}</p>`;
                                                return;
                                            }
                                            renderDeleteWmsQueries(data.queries);
                                        })
                                        .catch(err => {
                                            document.getElementById('delete-wms-content').innerHTML = `<p style="color:#ef4444;">Erro ao carregar: ${err}</p>`;
                                        });
                                };

                                window.closeDeleteWmsModal = function () {
                                    document.getElementById('delete-wms-modal').style.display = 'none';
                                };

                                window.renderDeleteWmsQueries = function (queries) {
                                    const content = document.getElementById('delete-wms-content');
                                    let html = '';

                                    if (queries.length === 0) {
                                        html = `<div style="text-align:center; padding: 2rem; color: #22c55e;">
                                                                                                                <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
                                                                                                                <div style="font-size: 1.1rem; font-weight: bold;">Nenhum item para excluir!</div>
                                                                                                                <div style="font-size: 0.9rem; color: #64748b; margin-top: 0.5rem;">Não existem itens inativos no GTIWMS que também estejam inativos no GACE.</div>
                                                                                                            </div>`;
                                        content.innerHTML = html;
                                        return;
                                    }

                                    html += `<p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1rem;">As queries abaixo irão <strong>EXCLUIR</strong> (DELETE) itens do menu_item do GTIWMS que estão <strong>Inativos no WMS</strong> E <strong>Inativos no GACE</strong>.</p>`;

                                    html += `<div style="display: flex; flex-direction: column; gap: 0.5rem;">`;
                                    queries.forEach((item, idx) => {
                                        html += renderQueryCard(item.sql, `${item.recurso} - ${item.rotulo || ''}`, 'delete', idx);
                                    });
                                    html += `</div>`;

                                    content.innerHTML = html;
                                };

                                window.copyAllDeleteWmsQueries = function () {
                                    const sqlElements = document.querySelectorAll('#delete-wms-content .fix-query-sql');
                                    if (sqlElements.length === 0) {
                                        alert('Nenhuma query para copiar.');
                                        return;
                                    }
                                    const allQueries = Array.from(sqlElements).map(el => el.textContent).join('\n');
                                    navigator.clipboard.writeText(allQueries).then(() => {
                                        alert('✅ Todas as ' + sqlElements.length + ' queries foram copiadas!');
                                    }).catch(err => {
                                        alert('Erro ao copiar: ' + err);
                                    });
                                };

                                window.renderFixDatabaseQueries = function (data) {
                                    const content = document.getElementById('fix-database-content');
                                    let html = '';

                                    const totalCount = data.recursos.length + data.perfis.length + data.permissoes.length;
                                    if (totalCount === 0) {
                                        html = `<div style="text-align:center; padding: 2rem; color: #22c55e;">
                                                                                                        <div style="font-size: 3rem; margin-bottom: 1rem;">✅</div>
                                                                                                        <div style="font-size: 1.1rem; font-weight: bold;">Banco está sincronizado!</div>
                                                                                                        <div style="font-size: 0.9rem; color: #64748b; margin-top: 0.5rem;">Nenhum recurso, perfil ou permissão precisa ser inativado.</div>
                                                                                                    </div>`;
                                        content.innerHTML = html;
                                        return;
                                    }

                                    html += `<p style="font-size: 0.85rem; color: #64748b; margin-bottom: 1rem;">As queries abaixo irão marcar como <strong>inativo</strong> os itens que existem no banco mas <strong>não estão no JSON</strong> carregado.</p>`;

                                    // Recursos Section
                                    if (data.recursos.length > 0) {
                                        html += `<div style="margin-bottom: 1.5rem;">
                                                                                                        <h4 style="margin: 0 0 0.75rem 0; color: #334155; font-size: 1rem; display: flex; align-items: center; gap: 6px;">
                                                                                                            <span>🗃️</span> Recursos (${data.recursos.length})
                                                                                                        </h4>
                                                                                                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">`;
                                        data.recursos.forEach((item, idx) => {
                                            html += renderQueryCard(item.sql, `${item.codigo} - ${item.descricao || ''}`, 'recurso', idx);
                                        });
                                        html += `</div></div>`;
                                    }

                                    // Perfis Section
                                    if (data.perfis.length > 0) {
                                        html += `<div style="margin-bottom: 1.5rem;">
                                                                                                        <h4 style="margin: 0 0 0.75rem 0; color: #334155; font-size: 1rem; display: flex; align-items: center; gap: 6px;">
                                                                                                            <span>👤</span> Perfis (${data.perfis.length})
                                                                                                        </h4>
                                                                                                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">`;
                                        data.perfis.forEach((item, idx) => {
                                            html += renderQueryCard(item.sql, `${item.nome} (recursos: ${item.recursos || 'N/A'})`, 'perfil', idx);
                                        });
                                        html += `</div></div>`;
                                    }

                                    // Permissoes Section
                                    if (data.permissoes.length > 0) {
                                        html += `<div style="margin-bottom: 1.5rem;">
                                                                                                        <h4 style="margin: 0 0 0.75rem 0; color: #334155; font-size: 1rem; display: flex; align-items: center; gap: 6px;">
                                                                                                            <span>🔐</span> Permissões (${data.permissoes.length})
                                                                                                        </h4>
                                                                                                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">`;
                                        data.permissoes.forEach((item, idx) => {
                                            html += renderQueryCard(item.sql, `${item.recurso}.${item.acao}`, 'permissao', idx);
                                        });
                                        html += `</div></div>`;
                                    }

                                    content.innerHTML = html;
                                };

                                function renderQueryCard(sql, label, type, idx) {
                                    const escapedSql = sql.replace(/'/g, "\\'").replace(/"/g, '&quot;');
                                    return `<div style="background: white; border: 1px solid #e2e8f0; border-radius: 6px; padding: 0.75rem; display: flex; align-items: center; justify-content: space-between; gap: 1rem;" data-query-type="${type}">
                                                                                                    <div style="flex: 1; min-width: 0;">
                                                                                                        <div style="font-size: 0.8rem; color: #64748b; margin-bottom: 4px;">${label}</div>
                                                                                                        <code style="font-size: 0.75rem; color: #334155; word-break: break-all; display: block;" class="fix-query-sql">${sql}</code>
                                                                                                    </div>
                                                                                                    <button onclick="copyFixQuery(this, '${escapedSql}')" style="flex-shrink: 0; background: #3b82f6; color: white; border: none; padding: 0.4rem 0.75rem; border-radius: 4px; cursor: pointer; font-size: 0.75rem;">📋 Copiar</button>
                                                                                                </div>`;
                                }

                                window.copyFixQuery = function (btn, sql) {
                                    navigator.clipboard.writeText(sql).then(() => {
                                        const originalText = btn.innerText;
                                        btn.innerText = '✅ Copiado!';
                                        btn.style.background = '#22c55e';
                                        setTimeout(() => {
                                            btn.innerText = originalText;
                                            btn.style.background = '#3b82f6';
                                        }, 1500);
                                    }).catch(err => {
                                        alert('Erro ao copiar: ' + err);
                                    });
                                };


                                // Resource Options Logic
                                window.currentOptResource = null;

                                window.currentOptDesc = ''; // Global storage for description

                                window.openResourceOptions = function (code) {
                                    window.currentOptResource = code;
                                    document.getElementById('opt-res-code').innerText = code;

                                    // Determine layout based on presence
                                    const jsonVal = document.getElementById('json-input').value;
                                    let inJson = false;
                                    let desc = '';

                                    try {
                                        // Check if in JSON
                                        if (jsonVal) {
                                            const j = JSON.parse(jsonVal);
                                            const list = Array.isArray(j) ? j : (j.recursos || []);
                                            inJson = list.some(r => r.recurso === code || r.codigo === code);
                                        }

                                        // Try to find description from DOM
                                        const domItem = document.querySelector(`.gace-item[data-recurso="${code}"]`) || document.querySelector(`.tree-item[data-recurso="${code}"]`);
                                        if (domItem) {
                                            desc = domItem.dataset.descricao || domItem.innerText; // Fallback
                                            // Clean up if it grabbed too much text
                                            if (!domItem.dataset.descricao && desc.includes('\n')) {
                                                desc = desc.split('\n')[0].trim();
                                            }
                                        }
                                    } catch (e) { }

                                    window.currentOptDesc = desc; // Store safe

                                    const container = document.querySelector('#resource-options-modal .modal-content > div > div');
                                    container.innerHTML = ''; // Clear buttons

                                    if (inJson) {
                                        container.innerHTML = `
                                                                                    <button class="btn" onclick="removeResourceFromJson()"
                                                                                        style="background-color: #ef4444; color: white; justify-content: flex-start; width: 100%;">
                                                                                        <span>🗑️</span> Remove from JSON
                                                                                    </button>
                                                                                `;
                                    } else {
                                        container.innerHTML = `
                                                                                    <p style="font-size:0.85rem; color:#64748b; margin-bottom:1rem;">This resource is missing from your JSON input.</p>
                                                                                    <button class="btn" onclick="openImportModal()"
                                                                                        style="background-color: var(--primary); color: white; justify-content: flex-start; width: 100%;">
                                                                                        <span>📥</span> Import to JSON
                                                                                    </button>
                                                                                `;
                                    }

                                    document.getElementById('resource-options-modal').style.display = 'flex';
                                };

                                window.toggleImportProfileFields = function() {
                                    const chk = document.getElementById('import-exclusive');
                                    const fields = document.getElementById('import-profile-fields');
                                    if(chk.checked) {
                                        fields.style.display = 'block';
                                    } else {
                                        fields.style.display = 'none';
                                    }
                                };

                                window.openImportModal = function () {
                                    const code = window.currentOptResource;
                                    const desc = window.currentOptDesc;

                                    document.getElementById('resource-options-modal').style.display = 'none'; // Close logic modal
                                    document.getElementById('import-modal').style.display = 'flex';

                                    document.getElementById('import-code').innerText = code;
                                    document.getElementById('import-desc').value = desc || '';

                                    // Pre-fill profile fields
                                    const pId = 'ACESSO_' + code.toUpperCase();
                                    document.getElementById('import-exclusive').checked = true;
                                    document.getElementById('import-profile-fields').style.display = 'block';

                                    document.getElementById('import-profile-id').value = pId;
                                    document.getElementById('import-profile-name-input').value = pId; // Default name same as ID usually
                                    document.getElementById('import-profile-desc').value = 'Acesso ao recurso ' + code;


                                    // Populate Profiles from JSON
                                    const sel = document.getElementById('import-profiles');
                                    sel.innerHTML = '';

                                    try {
                                        const jsonVal = document.getElementById('json-input').value;
                                        const j = JSON.parse(jsonVal);

                                        if (j.perfis && Array.isArray(j.perfis)) {
                                            // Sort alpha
                                            j.perfis.sort((a, b) => a.nome.localeCompare(b.nome));

                                            j.perfis.forEach(p => {
                                                const opt = document.createElement('option');
                                                opt.value = p.nome;
                                                opt.innerText = p.nome;
                                                sel.appendChild(opt);
                                            });
                                        }
                                    } catch (e) { }
                                };

                                window.executeImport = function () {
                                    const code = document.getElementById('import-code').innerText;
                                    const desc = document.getElementById('import-desc').value;
                                    const createExclusive = document.getElementById('import-exclusive').checked;
                                    const selectedProfiles = Array.from(document.getElementById('import-profiles').selectedOptions).map(o => o.value);

                                    try {
                                        let val = document.getElementById('json-input').value;
                                        let json = val ? JSON.parse(val) : { versao: 0, recursos: [], perfis: [] };

                                        // Ensure structure
                                        if (Array.isArray(json)) {
                                            // If array root, convert to object root to support profiles?
                                            // Or just append to array if that's the only structure?
                                            // User requirement implies profiles support, so typically object root.
                                            // Let's assume object root if we are doing import.
                                            json = { versao: 1, recursos: json, perfis: [] };
                                        }
                                        if (!json.recursos) json.recursos = [];
                                        if (!json.perfis) json.perfis = [];

                                        // 1. Add Resource
                                        // Check if already exists (safeguard)
                                        if (!json.recursos.find(r => r.recurso === code)) {
                                            json.recursos.push({
                                                recurso: code,
                                                descricao: desc, // Use collected description
                                                permissoes: [
                                                    { acao: '*', descricao: 'Acesso completo' }
                                                ]
                                            });
                                        }

                                        // 2. Create Exclusive Profile
                                        if (createExclusive) {
                                            const pId = document.getElementById('import-profile-id').value;
                                            const pName = document.getElementById('import-profile-name-input').value; // 'nome'
                                            const pDesc = document.getElementById('import-profile-desc').value;

                                            if (!pId || !pName) {
                                                return alert('Por favor, preencha o ID e Nome do perfil exclusivo.');
                                            }

                                            if (!json.perfis.find(p => (p.perfil || '').toLowerCase() === pId.toLowerCase() || (p.nome || '').toLowerCase() === pName.toLowerCase())) {
                                                // User request: permissoes: { [recurso]: ["*"] }
                                                const perms = {};
                                                perms[code] = ["*"];

                                                json.perfis.push({
                                                    perfil: pId, // Using the ID field
                                                    nome: pName,
                                                    descricao: pDesc,
                                                    permissoes: perms
                                                });
                                            } else {
                                                // Profile exists?
                                                alert('Aviso: Um perfil com esse ID ou Nome já existe. O perfil não foi recriado.');
                                            }
                                        }

                                        // 3. Add to Selected Profiles
                                        selectedProfiles.forEach(pName => {
                                            const p = json.perfis.find(x => x.nome === pName);
                                            if (p) {
                                                // Ensure permissoes is object
                                                if (!p.permissoes || Array.isArray(p.permissoes)) { p.permissoes = {}; }

                                                // Add if not present
                                                if (!p.permissoes[code]) {
                                                    p.permissoes[code] = ['*'];
                                                }
                                            }
                                        });

                                        // 4. Version
                                        json.versao = (parseInt(json.versao) || 0) + 1;

                                        // Save
                                        document.getElementById('json-input').value = JSON.stringify(json, null, 2);
                                        document.getElementById('import-modal').style.display = 'none';
                                        window.loadFromInput();

                                    } catch (e) {
                                        alert('Error importing: ' + e.message);
                                    }
                                };


                                window.removeResourceFromJson = function () {
                                    if (!window.currentOptResource) return;
                                    const code = window.currentOptResource;

                                    if (!confirm(`Tem certeza que deseja remover o recurso '${code}' do JSON input?
                                                                        Esta ação irá:
                                                                        - Remover o recurso da lista
                                                                        - Remover o perfil exclusivo (ACESSO_${code})
                                                                        - Remover este recurso de outros perfis
                                                                        - Incrementar a versão do JSON`)) return;

                                    try {
                                        const val = document.getElementById('json-input').value;
                                        if (!val) return;

                                        let json = JSON.parse(val);

                                        // Handle both array root or object root
                                        let recursosCtx = Array.isArray(json) ? json : (json.recursos || []);

                                        // 1. Remove Resource
                                        const newRecursos = recursosCtx.filter(r => {
                                            const rCode = r.recurso || r.codigo;
                                            return rCode !== code;
                                        });

                                        if (Array.isArray(json)) {
                                            json = newRecursos;
                                        } else {
                                            json.recursos = newRecursos;

                                            // Handle Profiles
                                            if (json.perfis && Array.isArray(json.perfis)) {
                                                // Filter profiles:
                                                // 1. If profile has the resource AND it's the only one -> Remove profile (Exclusive)
                                                // 2. If profile has the resource AND has others -> Keep profile, remove resource (Non-exclusive)
                                                // 3. If profile doesn't have the resource -> Keep profile

                                                json.perfis = json.perfis.filter(p => {
                                                    let hasResource = false;
                                                    let resourceCount = 0;

                                                    // Check Permissoes array (standard)
                                                    if (p.permissoes && Array.isArray(p.permissoes)) {
                                                        resourceCount += p.permissoes.length;
                                                        const idx = p.permissoes.findIndex(perm => perm.recurso === code);
                                                        if (idx !== -1) {
                                                            hasResource = true;
                                                            // Remove it from the array for now (if we keep the profile)
                                                            // But wait, filter shouldn't mutate if we are planning to return false later?
                                                            // Actually, we can mutate here because if we return false, the whole object is dropped.
                                                            // If we return true, we want the mutated (cleaned) object.
                                                            p.permissoes.splice(idx, 1);
                                                        }
                                                    }

                                                    // Check Recursos array (legacy/alt)
                                                    if (p.recursos && Array.isArray(p.recursos)) {
                                                        resourceCount += p.recursos.length;
                                                        const idx = p.recursos.indexOf(code);
                                                        if (idx !== -1) {
                                                            hasResource = true;
                                                            p.recursos.splice(idx, 1);
                                                        }
                                                    }

                                                    if (hasResource) {
                                                        // It had the resource.
                                                        // If it was the ONLY resource (count === 1), then this was an exclusive profile.
                                                        // We should REMOVE this profile (return false).
                                                        if (resourceCount === 1) {
                                                            return false;
                                                        }
                                                        // If it had others, we kept the profile (return true), 
                                                        // and we already removed the resource from the arrays above.
                                                        return true;
                                                    }

                                                    // Did not have the resource, keep as is.
                                                    return true;
                                                });
                                            }

                                            // 4. Increment Version
                                            if (json.versao) {
                                                json.versao = (parseInt(json.versao) || 0) + 1;
                                            }
                                        }

                                        document.getElementById('json-input').value = JSON.stringify(json, null, 2);
                                        document.getElementById('resource-options-modal').style.display = 'none';

                                        // Reload
                                        window.loadFromInput();

                                        // Show toast/alert
                                        // alert('Recurso removido com sucesso!');

                                    } catch (e) {
                                        alert('Erro ao processar JSON: ' + e.message);
                                    }
                                };

                                window.copyAllFixQueries = function () {
                                    const sqlElements = document.querySelectorAll('#fix-database-content .fix-query-sql');
                                    if (sqlElements.length === 0) {
                                        alert('Nenhuma query para copiar.');
                                        return;
                                    }
                                    const allQueries = Array.from(sqlElements).map(el => el.textContent).join('\n');
                                    navigator.clipboard.writeText(allQueries).then(() => {
                                        alert('✅ Todas as ' + sqlElements.length + ' queries foram copiadas!');
                                    }).catch(err => {
                                        alert('Erro ao copiar: ' + err);
                                    });
                                };

                                window.onload = function () {
                                    window.syncStatusMeta();
                                    window.checkInitialConsistency();
                                    window.showPresenceBadges();
                                };

                            </script>
@endsection