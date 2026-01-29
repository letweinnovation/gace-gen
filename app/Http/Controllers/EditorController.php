<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class EditorController extends Controller
{
    public function index()
    {
        // 1. Fetch available GACE resources
        $gaceResources = [];
        try {
            $gaceResources = DB::connection('mysql_gradegace')
                ->table('recurso')
                ->select('codigo', 'descricao', 'indInativo')
                ->where('idAplicacao', 9)
                // Removed where indInativo=0 to show all
                ->orderBy('codigo')
                ->get();
        } catch (\Exception $e) { /* Ignore or mock */
        }

        // 2. Fetch GTIWMS Menu Tree (Categories + Items)
        $menuTree = [];
        try {
            $categories = DB::connection('mysql_gtiwms')
                ->table('menu_categoria')
                ->select('ID', 'ROTULO', 'ORDEM')
                ->orderBy('ORDEM')
                ->get();

            $items = DB::connection('mysql_gtiwms')
                ->table('menu_item')
                ->select('ID', 'ID_MENU_CATEGORIA', 'ROTULO', 'ITEM', 'ORDEM', 'ATIVO')
                ->orderBy('ORDEM')
                ->get()
                ->groupBy('ID_MENU_CATEGORIA');

            foreach ($categories as $cat) {
                $menuTree[] = [
                    'id' => $cat->ID,
                    'label' => $cat->ROTULO,
                    'items' => $items->get($cat->ID, collect([]))->map(function ($item) {
                        return [
                            'id' => $item->ID,
                            'label' => $item->ROTULO,
                            'recurso' => $item->ITEM,
                            'ativo' => $item->ATIVO
                        ];
                    })
                ];
            }
        } catch (\Exception $e) {
            // Mock if offline
            $menuTree = [
                ['id' => 1, 'label' => 'Configuração', 'items' => []],
                ['id' => 2, 'label' => 'Relatórios', 'items' => []]
            ];
        }

        // 3. Fetch Existing Profiles with Resource Count
        $gaceProfiles = [];
        $uniqueProfileMap = [];
        try {
            $gaceProfiles = DB::connection('mysql_gradegace')
                ->table('perfil as p')
                ->leftJoin('permissao_perfil as pp', 'p.id', '=', 'pp.idPerfil')
                ->leftJoin('permissao as perm', function ($join) {
                    $join->on('pp.idPermissao', '=', 'perm.id')
                        ->where('perm.indInativo', 0);
                })
                ->select('p.id', 'p.nome', DB::raw('COUNT(DISTINCT perm.idRecurso) as resource_count'))
                ->where('p.idAplicacao', 9)
                ->where('p.indInativo', 0)
                ->groupBy('p.id', 'p.nome')
                ->orderBy('p.nome')
                ->get();

            // 4. Identify Resources with at least one Exclusive Profile
            // (Regardless of profile name, does it have a profile dedicated JUST to it?)
            $coveredCodes = DB::connection('mysql_gradegace')
                ->table('perfil as p')
                ->join('permissao_perfil as pp', 'p.id', '=', 'pp.idPerfil')
                ->join('permissao as perm', 'pp.idPermissao', '=', 'perm.id')
                ->join('recurso as r', 'perm.idRecurso', '=', 'r.id')
                ->where('p.idAplicacao', 9)
                ->where('p.indInativo', 0)
                ->where('perm.indInativo', 0)
                ->groupBy('p.id')
                ->havingRaw('COUNT(DISTINCT perm.idRecurso) = 1')
                ->pluck(DB::raw('MAX(r.codigo)'));

            foreach ($coveredCodes as $code) {
                // Normalize to uppercase to ensure case-insensitive matching
                if ($code) {
                    $uniqueProfileMap[strtoupper($code)] = true;
                }
            }

        } catch (\Exception $e) { /* Ignore */
        }

        // 4. Mark GACE resources with unique profile status
        foreach ($gaceResources as $res) {
            // Check against normalized map
            $res->has_unique_profile = isset($uniqueProfileMap[strtoupper($res->codigo)]);
        }

        // 5. Prepare Resources Without Profile List
        $resourcesWithoutProfile = collect($gaceResources)->filter(function ($r) {
            return !$r->has_unique_profile;
        })->values();

        return view('editor.index', compact('gaceResources', 'menuTree', 'gaceProfiles', 'resourcesWithoutProfile'));
    }

    public function createResource(Request $request)
    {
        // Inputs
        $resourceName = $request->input('resource_name');
        $resourceDesc = $request->input('resource_desc');
        $createIsolated = $request->boolean('isolated');
        $profileIds = $request->input('profiles', []);

        // Logic to generate SQL for:
        // 1. RECURSO (codigo, descricao, ...)
        // 2. PERMISSAO (idRecurso, acao=*)
        // 3. PERFIL (if isolated)
        // 4. PERMISSAO_PERFIL (links)

        $sql = "-- Generated SQL for New Resource: $resourceName\n\n";

        // 1. Resource
        // Using variables in SQL for safety/reproducibility in scripts usually better, but here simple text
        $sql .= "-- 1. Create Resource\n";
        $sql .= "INSERT INTO recurso (idAplicacao, codigo, descricao, indInativo, uptversion) VALUES (9, '$resourceName', '$resourceDesc', 0, 1);\n";
        $sql .= "SET @recId = LAST_INSERT_ID();\n\n";

        // 2. Permission (default Action *)
        $sql .= "-- 2. Create Default Permission (*)\n";
        $sql .= "INSERT INTO permissao (idRecurso, acao, descricao, indInativo, uptversion) VALUES (@recId, '*', 'Acesso Completo', 0, 1);\n";
        $sql .= "SET @permId = LAST_INSERT_ID();\n\n";

        // 3. Isolated Profile
        if ($createIsolated) {
            $isoName = "ACESSO_" . strtoupper($resourceName);
            $sql .= "-- 3. Create Isolated Profile\n";
            $sql .= "INSERT INTO perfil (idAplicacao, codigo, nome, descricao, indImutavel, indInativo, uptversion) VALUES (9, '$isoName', '$isoName', 'Acesso ao recurso $resourceName', 0, 0, 1);\n";
            $sql .= "SET @isoProfId = LAST_INSERT_ID();\n";
            $sql .= "INSERT INTO permissao_perfil (idPermissao, idPerfil) VALUES (@permId, @isoProfId);\n\n";
        }

        // 4. Link to Existing Profiles
        if (!empty($profileIds)) {
            $sql .= "-- 4. Link to Existing Profiles\n";
            foreach ($profileIds as $pid) {
                // Ensure ID is int
                $pid = (int) $pid;
                $sql .= "INSERT INTO permissao_perfil (idPermissao, idPerfil) VALUES (@permId, $pid);\n";
            }
        }

        return response()->json(['sql' => $sql]);
    }
    public function generate(Request $request)
    {
        // Expecting { categories: [ { id: 1, items: [ { recurso: '...', descricao: '...' } ] } ] }
        $data = $request->input('structure');

        $sql = "-- SQL Updates for menu_item table\n";
        $sql .= "TRUNCATE TABLE menu_item; -- Optional: Clear old items if full replace\n\n";

        $jsonResources = [];

        foreach ($data as $cat) {
            $catId = $cat['id'];
            if (isset($cat['items']) && is_array($cat['items'])) {
                foreach ($cat['items'] as $index => $item) {
                    $desc = addslashes($item['descricao']);
                    $recurso = addslashes($item['recurso']);

                    // Mapping variables
                    $rotulo = $desc;
                    $itemKey = $recurso;
                    $ordem = ($index + 1) * 10;

                    // Fixed Defaults for compliance
                    $url = '#';
                    $ativo = 1;
                    $idMenuPlano = 6;
                    $icone = '';
                    $target = '';

                    // Conforming INSERT statement
                    $sql .= "INSERT INTO menu_item (ID_MENU_CATEGORIA, ITEM, ROTULO, URL, ORDEM, ATIVO, ID_MENU_PLANO, ICONE, TARGET) VALUES ($catId, '$itemKey', '$rotulo', '$url', $ordem, $ativo, $idMenuPlano, '$icone', '$target');\n";

                    // Reconstruct JSON part if needed
                    $jsonResources[] = [
                        'recurso' => $recurso,
                        'descricao' => $desc,
                        // Add defaults or preserve original permissions if passed
                        'permissoes' => [['acao' => '*', 'descricao' => 'Acesso completo']]
                    ];
                }
            }
        }

        $finalJson = [
            'codigo' => 'GACE_GENERATED',
            'nome' => 'Generated Config',
            'versao' => 1,
            'recursos' => $jsonResources,
            'perfis' => [] // Valid perfis could be added here
        ];

        return response()->json([
            'json' => json_encode($finalJson, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE),
            'sql' => $sql
        ]);
    }
    public function validateAndLoad(Request $request)
    {
        try {
            $jsonInput = $request->input('json');

            if (empty($jsonInput)) {
                return response()->json(['error' => 'Empty JSON input'], 400);
            }

            if (is_string($jsonInput)) {
                $decoded = json_decode($jsonInput, true);
                if (json_last_error() !== JSON_ERROR_NONE) {
                    return response()->json(['error' => 'Invalid JSON Format: ' . json_last_error_msg()], 400);
                }
                $jsonInput = $decoded;
            }

            if (!is_array($jsonInput)) {
                return response()->json(['error' => 'JSON must be an object/array'], 400);
            }

            // Extract logic
            $items = $jsonInput['recursos'] ?? [];
            $validatedItems = [];
            $jsonCodes = [];

            // 1. Fetch DB Data with Status
            $dbRecursos = [];
            $uniqueProfileMap = [];
            try {
                // indInativo: 0 = Active, 1 = Inactive
                $rawGace = DB::connection('mysql_gradegace')->select("SELECT codigo, indInativo, descricao FROM recurso WHERE idAplicacao = 9");
                foreach ($rawGace as $r) {
                    $dbRecursos[$r->codigo] = (object) [
                        'active' => $r->indInativo == 0,
                        'desc' => $r->descricao
                    ];
                }

                $rawProfiles = DB::connection('mysql_gradegace')->select("SELECT nome FROM perfil WHERE idAplicacao = 9 AND indInativo = 0 AND nome LIKE 'ACESSO_%'");
                foreach ($rawProfiles as $p) {
                    $uniqueProfileMap[$p->nome] = true;
                }
            } catch (\Exception $e) {
                // Log? 
            }

            $dbMenuItems = [];
            try {
                // ATIVO: 1 = Active, 0 = Inactive
                $rawMenu = DB::connection('mysql_gtiwms')->select("
                    SELECT mi.ROTULO, mi.ITEM, mi.ATIVO, mc.ROTULO as CATEGORIA 
                    FROM menu_item mi 
                    LEFT JOIN menu_categoria mc ON mi.ID_MENU_CATEGORIA = mc.ID
                ");
                foreach ($rawMenu as $m) {
                    $code = $m->ITEM;
                    if ($code) {
                        $dbMenuItems[$code] = (object) [
                            'active' => $m->ATIVO == 1,
                            'rotulo' => $m->ROTULO,
                            'categoria' => $m->CATEGORIA
                        ];
                    }
                }
            } catch (\Exception $e) {
            }

            // 2. Validate JSON Items - Three-Way Check
            foreach ($items as $item) {
                $res = $item['recurso'];
                $desc = $item['descricao'];

                // Presence flags
                $inJson = true;
                $inGace = isset($dbRecursos[$res]);
                $inWms = isset($dbMenuItems[$res]);

                // Active flags (only relevant if present)
                $gaceActive = $inGace && $dbRecursos[$res]->active;
                $wmsActive = $inWms && $dbMenuItems[$res]->active;

                $jsonCodes[$res] = true;

                // Build status indicators
                $presence = [];
                $presence[] = '✅ JSON';
                $presence[] = $inGace ? ($gaceActive ? '✅ GACE' : '⚠️ GACE (Inativo)') : '❌ GACE';
                $presence[] = $inWms ? ($wmsActive ? '✅ WMS' : '⚠️ WMS (Inativo)') : '❌ WMS';

                // Determine overall status
                // GREEN = All 3 present AND all active
                // YELLOW = Present but some inactive
                // RED = Missing from any required system
                $status = 'valid';
                $errors = [];

                if (!$inGace) {
                    $status = 'error';
                    $errors[] = 'Faltando no GACE';
                } elseif (!$gaceActive) {
                    $status = 'warning';
                    $errors[] = 'Inativo no GACE';
                }

                if (!$inWms) {
                    $status = $status === 'error' ? 'error' : 'warning';
                    $errors[] = 'Faltando no GTIWMS';
                } elseif (!$wmsActive) {
                    $status = $status === 'error' ? 'error' : 'warning';
                    $errors[] = 'Inativo no GTIWMS';
                }

                // Only GREEN if all 3 present and all active
                if ($inJson && $inGace && $gaceActive && $inWms && $wmsActive) {
                    $status = 'valid';
                    $errors = [];
                }

                $validatedItems[] = [
                    'recurso' => $res,
                    'descricao' => $desc,
                    'status' => $status,
                    'error_msg' => implode(' | ', $errors),
                    'presence' => implode(' | ', $presence),
                    'in_json' => $inJson,
                    'in_gace' => $inGace,
                    'in_wms' => $inWms,
                    'gace_active' => $gaceActive,
                    'wms_active' => $wmsActive,
                    'wms_categoria' => $inWms ? $dbMenuItems[$res]->categoria : null,
                    'has_unique_profile' => isset($uniqueProfileMap['ACESSO_' . strtoupper($res)])
                ];
            }

            // 3. Find Missing Active Items (Rules 2 & 3)
            // Active in GACE -> Must check if in JSON
            foreach ($dbRecursos as $code => $info) {
                if ($info->active) {
                    if (!isset($jsonCodes[$code])) {
                        // Build presence badges
                        $presence = [];
                        $presence[] = '❌ JSON';
                        $presence[] = $dbRecursos[$code]->active ? '✅ GACE' : '⚠️ GACE (Inativo)';
                        $presence[] = isset($dbMenuItems[$code]) ? ($dbMenuItems[$code]->active ? '✅ WMS' : '⚠️ WMS (Inativo)') : '❌ WMS';

                        $validatedItems[] = [
                            'recurso' => $code,
                            'descricao' => $info->desc,
                            'status' => 'missing_in_json',
                            'error_msg' => 'Active in GACE but missing in JSON (Rule 2)',
                            'presence' => implode(' | ', $presence),
                            'wms_categoria' => isset($dbMenuItems[$code]) ? $dbMenuItems[$code]->categoria : null,
                            'has_unique_profile' => isset($uniqueProfileMap['ACESSO_' . strtoupper($code)])
                        ];
                        $jsonCodes[$code] = true; // Mark handled
                    }
                }
            }

            // Active in GTIWMS -> Must check if in JSON (and GACE)
            foreach ($dbMenuItems as $code => $info) {
                if ($info->active) {
                    if (!isset($jsonCodes[$code])) {
                        // Build presence badges
                        $presence = [];
                        $presence[] = '❌ JSON';
                        $presence[] = isset($dbRecursos[$code]) ? ($dbRecursos[$code]->active ? '✅ GACE' : '⚠️ GACE (Inativo)') : '❌ GACE';
                        $presence[] = '✅ WMS';

                        // Violation: Active in WMS, missing in JSON
                        $validatedItems[] = [
                            'recurso' => $code,
                            'descricao' => $info->rotulo,
                            'status' => 'missing_in_json',
                            'error_msg' => 'Active in GTIWMS but missing in JSON (Rule 3)',
                            'presence' => implode(' | ', $presence),
                            'wms_categoria' => $info->categoria,
                            'has_unique_profile' => isset($uniqueProfileMap['ACESSO_' . strtoupper($code)])
                        ];
                        // Also check GACE consistency for this missing item
                        if (isset($dbRecursos[$code]) && !$dbRecursos[$code]->active) {
                            // Current item has multiple errors, but last one wins in array add?
                            // Actually we just added it.
                        }
                    }
                }
            }

        } catch (\Exception $e) {
            return response()->json(['error' => 'Server Error: ' . $e->getMessage()], 500);
        }

        return response()->json($validatedItems);
    }

    public function checkConsistency(Request $request)
    {
        $discrepancies = [];

        try {
            // 1. Fetch DB Data
            $gaceRaw = DB::connection('mysql_gradegace')
                ->table('recurso')
                ->select('codigo', 'indInativo')
                ->where('idAplicacao', 9)
                ->get()
                ->keyBy('codigo');

            $wmsRaw = DB::connection('mysql_gtiwms')
                ->table('menu_item')
                ->select('ITEM', 'ATIVO')
                ->get()
                ->keyBy('ITEM');

            // 2. Check for Discrepancies
            // Loop through all WMS items
            foreach ($wmsRaw as $code => $wms) {
                // If WMS is Active (ATIVO=1)
                if ($wms->ATIVO == 1) {
                    // Check GACE Status
                    if (isset($gaceRaw[$code])) {
                        $gace = $gaceRaw[$code];
                        if ($gace->indInativo == 1) {
                            // Violation: WMS Active / GACE Inactive
                            $discrepancies[] = [
                                'recurso' => $code,
                                'status' => 'warning',
                                'error_msg' => 'Active in GTIWMS but Inactive in GACE'
                            ];
                        }
                    } else {
                        // Warning: WMS Active / Missing in GACE
                        $discrepancies[] = [
                            'recurso' => $code,
                            'status' => 'warning',
                            'error_msg' => 'Active in GTIWMS but Missing in GACE'
                        ];
                    }
                }
            }

            // Loop through GACE items
            foreach ($gaceRaw as $code => $gace) {
                // If GACE is active
                if ($gace->indInativo == 0) {
                    if (isset($wmsRaw[$code])) {
                        $wms = $wmsRaw[$code];
                        if ($wms->ATIVO == 0) {
                            // Warning: GACE Active / WMS Inactive
                            $discrepancies[] = [
                                'recurso' => $code,
                                'status' => 'warning',
                                'error_msg' => 'Active in GACE but Inactive in GTIWMS'
                            ];
                        }
                    }
                }
            }

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        return response()->json($discrepancies);
    }
    public function getProfilePermissions($id)
    {
        try {
            $codes = DB::connection('mysql_gradegace')
                ->table('permissao_perfil as pp')
                ->join('permissao as p', 'pp.idPermissao', '=', 'p.id')
                ->join('recurso as r', 'p.idRecurso', '=', 'r.id')
                ->where('pp.idPerfil', $id)
                ->where('r.idAplicacao', 9)
                ->select('r.codigo')
                ->distinct()
                ->pluck('codigo');

            return response()->json($codes);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }

    public function generateInactivateQueries(Request $request)
    {
        $jsonCodes = $request->input('json_codes', []);

        if (empty($jsonCodes)) {
            return response()->json(['error' => 'No JSON codes provided'], 400);
        }

        $queries = [
            'recursos' => [],
            'perfis' => [],
            'permissoes' => []
        ];

        try {
            // 1. Find active recursos not in JSON
            $recursosToInactivate = DB::connection('mysql_gradegace')
                ->table('recurso')
                ->select('id', 'codigo', 'descricao')
                ->where('idAplicacao', 9)
                ->where('indInativo', 0)
                ->whereNotIn('codigo', $jsonCodes)
                ->get();

            foreach ($recursosToInactivate as $rec) {
                $queries['recursos'][] = [
                    'codigo' => $rec->codigo,
                    'descricao' => $rec->descricao,
                    'sql' => "UPDATE recurso SET indInativo = 1 WHERE id = {$rec->id} AND indInativo = 0; -- {$rec->codigo}"
                ];
            }

            // 2. Find active perfis that only grant access to recursos NOT in JSON
            // A perfil should be inactivated if ALL its recursos are not in the JSON
            $perfilsWithRecursos = DB::connection('mysql_gradegace')
                ->table('perfil as p')
                ->join('permissao_perfil as pp', 'p.id', '=', 'pp.idPerfil')
                ->join('permissao as perm', 'pp.idPermissao', '=', 'perm.id')
                ->join('recurso as r', 'perm.idRecurso', '=', 'r.id')
                ->select('p.id', 'p.nome', DB::raw('GROUP_CONCAT(DISTINCT r.codigo) as recursos'))
                ->where('p.idAplicacao', 9)
                ->where('p.indInativo', 0)
                ->where('r.idAplicacao', 9)
                ->groupBy('p.id', 'p.nome')
                ->get();

            foreach ($perfilsWithRecursos as $perfil) {
                $perfilRecursos = explode(',', $perfil->recursos);
                $hasAnyJsonRecurso = false;
                foreach ($perfilRecursos as $rec) {
                    if (in_array($rec, $jsonCodes)) {
                        $hasAnyJsonRecurso = true;
                        break;
                    }
                }
                if (!$hasAnyJsonRecurso) {
                    $queries['perfis'][] = [
                        'nome' => $perfil->nome,
                        'recursos' => $perfil->recursos,
                        'sql' => "UPDATE perfil SET indInativo = 1 WHERE id = {$perfil->id} AND indInativo = 0; -- {$perfil->nome}"
                    ];
                }
            }

            // 3. Find active permissoes for recursos not in JSON
            $permissoesToInactivate = DB::connection('mysql_gradegace')
                ->table('permissao as p')
                ->join('recurso as r', 'p.idRecurso', '=', 'r.id')
                ->select('p.id', 'p.acao', 'r.codigo')
                ->where('r.idAplicacao', 9)
                ->where('p.indInativo', 0)
                ->whereNotIn('r.codigo', $jsonCodes)
                ->get();

            foreach ($permissoesToInactivate as $perm) {
                $queries['permissoes'][] = [
                    'recurso' => $perm->codigo,
                    'acao' => $perm->acao,
                    'sql' => "UPDATE permissao SET indInativo = 1 WHERE id = {$perm->id} AND indInativo = 0; -- {$perm->codigo}.{$perm->acao}"
                ];
            }

        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }

        return response()->json($queries);
    }

    public function generateDeleteWmsQueries(Request $request)
    {
        try {
            // 1. Fetch Inactive GACE Resources (indInativo = 1)
            $inactiveGaceCodes = DB::connection('mysql_gradegace')
                ->table('recurso')
                ->where('idAplicacao', 9)
                ->where('indInativo', 1)
                ->pluck('codigo')
                ->toArray();

            // 2. Fetch Inactive GTIWMS Items (ATIVO = 0)
            $inactiveWmsItems = DB::connection('mysql_gtiwms')
                ->table('menu_item')
                ->select('ID', 'ITEM', 'ROTULO', 'ATIVO')
                ->where('ATIVO', 0)
                ->get();

            $queries = [];

            // 3. Match: If WMS Item is Inactive AND exists in Inactive GACE list -> Generate DELETE
            // Note: If ITEM is null or empty, we skip to avoid dangerous deletes
            foreach ($inactiveWmsItems as $wms) {
                if ($wms->ITEM && in_array($wms->ITEM, $inactiveGaceCodes)) {
                    $queries[] = [
                        'recurso' => $wms->ITEM,
                        'rotulo' => $wms->ROTULO,
                        'sql' => "DELETE FROM menu_item WHERE ITEM = '{$wms->ITEM}' AND ATIVO = 0; -- {$wms->ROTULO}"
                    ];
                }
            }

            return response()->json(['queries' => $queries]);
        } catch (\Exception $e) {
            return response()->json(['error' => $e->getMessage()], 500);
        }
    }
}
