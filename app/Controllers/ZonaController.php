<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\Anuncio;

/**
 * Navegación por zonas geográficas del marketplace.
 */
final class ZonaController extends Controller
{
    public function index(): void
    {
        $conteos = Anuncio::conteosPorZona();
        $zonas = zonas_con_conteos($conteos);
        $total = array_sum($conteos);

        $this->view('zonas/index', [
            'titulo'  => 'Minerales por zona geográfica',
            'zonas'   => $zonas,
            'total'   => $total,
            'meta'    => [
                'titulo'      => 'Minerales y proveedores por zona geográfica · Arcillas MX',
                'descripcion' => 'Explora ofertas de minas y proveedores por región de México: Noroeste, Noreste, Bajío, Occidente, Centro y Sur-Sureste, con anuncios y materiales de cada zona.',
                'canonical'   => canonical('/zonas'),
            ],
        ]);
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $zona = zona_por_slug((string) ($params['slug'] ?? ''));
        if ($zona === null) {
            $this->noEncontrado();
        }
        $filtros = [
            'zona'   => (string) $zona['slug'],
            'orden'  => (string) ($_GET['orden'] ?? 'relevancia'),
            'pagina' => (int) ($_GET['pagina'] ?? 1),
        ];
        $resultado = Anuncio::listarPublicos($filtros, 12);

        $todas = zonas_con_conteos(Anuncio::conteosPorZona());
        $otras = array_values(array_filter($todas, static fn (array $z): bool => $z['slug'] !== $zona['slug']));
        $otras = array_slice($otras, 0, 3);

        $this->view('zonas/show', [
            'titulo'    => 'Minerales en ' . $zona['nombre'],
            'zona'      => $zona,
            'resultado' => $resultado,
            'filtros'   => $filtros,
            'otras'     => $otras,
            'meta'      => [
                'titulo'      => 'Minerales y anuncios en ' . $zona['nombre'] . ' · Arcillas MX',
                'descripcion' => truncate((string) $zona['descripcion'], 155),
                'canonical'   => canonical('/zonas/' . $zona['slug']),
            ],
        ]);
    }
}
