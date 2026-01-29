<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ValidationController extends Controller
{
    public function index()
    {
        return view('validation.index');
    }

    public function validateJson(Request $request)
    {
        $validated = $request->validate([
            'json_content' => 'required|string',
        ]);

        $json = json_decode($validated['json_content'], true);

        if (!$json) {
            return back()->withErrors(['json_content' => 'Invalid JSON format. Please check syntax.']);
        }

        // 1. Fetch data from Gradegace
        // 1. Fetch data from Gradegace
        try {
            $gradegaceData = DB::connection('mysql_gradegace')->select("
                SELECT 
                    p.nome as perfil_nome,
                    r.codigo as recurso_nome,
                    r.descricao as recurso_descricao
                FROM
                    perfil p
                        LEFT JOIN
                    permissao_perfil pp ON (p.id = pp.idPerfil)
                        LEFT JOIN
                    permissao per ON (pp.idPermissao = per.id)
                        LEFT JOIN
                    recurso r ON (per.idRecurso = r.id)
                WHERE
                    p.idAplicacao = 9
            ");
        } catch (\Exception $e) {
            return back()->withErrors(['db_error' => 'Error connecting to Gradegace: ' . $e->getMessage()])->withInput();
        }

        // 2. Fetch from GTIWMS
        try {
            $gtiwmsData = DB::connection('mysql_gtiwms')->select("
                select 
                    mc.ROTULO as cat_desc, 
                    mi.ROTULO as item_desc,
                    mi.ITEM as item_codigo
                from menu_categoria mc 
                left join menu_item mi on (mc.ID = mi.ID_MENU_CATEGORIA)
            ");
        } catch (\Exception $e) {
            return back()->withErrors(['db_error' => 'Error connecting to GTIWMS: ' . $e->getMessage()])->withInput();
        }

        // Analyze
        $discrepancies = $this->analyze($json, $gradegaceData, $gtiwmsData);

        return view('validation.result', compact('discrepancies', 'json'));
    }

    private function analyze($json, $gradegace, $gtiwms)
    {
        $issues = [];

        // Map DB resources
        $dbRecursos = [];
        foreach ($gradegace as $row) {
            if ($row->recurso_nome) {
                $dbRecursos[$row->recurso_nome] = true;
            }
        }

        // Map GTI Items
        $menuItems = [];
        foreach ($gtiwms as $row) {
            if ($row->item_desc) {
                $menuItems[mb_strtolower(trim($row->item_desc))] = true;
            }
        }

        if (isset($json['recursos'])) {
            foreach ($json['recursos'] as $rec) {
                $name = $rec['recurso'] ?? '';
                $desc = $rec['descricao'] ?? '';

                // Check GACE
                if ($name && !isset($dbRecursos[$name])) {
                    $issues[] = [
                        'source' => 'GACE DB',
                        'message' => "Resource '{$name}' found in JSON but missing in Gradegace DB.",
                        'status' => 'critical'
                    ];
                }

                // Check Menu
                if ($desc && !isset($menuItems[mb_strtolower(trim($desc))])) {
                    $issues[] = [
                        'source' => 'GTIWMS Menu',
                        'message' => "Resource Description '{$desc}' found in JSON but matching Menu Item not found in GTIWMS.",
                        'status' => 'warning'
                    ];
                }
            }
        }

        // Also check Profiles if needed
        // The user example shows "perfis" array but the prompt focused on permissions/resources discrepancies.
        // Assuming resources is the main focus.

        return $issues;
    }
}
