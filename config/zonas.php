<?php
/**
 * Zonas geográficas del marketplace.
 *
 * Agrupación editorial de los 32 estados en seis zonas comerciales, pensada
 * para navegar anuncios y mostrar arte/imagen por región. No es una división
 * oficial: es una taxonomía de navegación y puede ajustarse aquí sin tocar
 * la base de datos. El estado del anuncio (`estado_ubicacion`) es el dato
 * canónico; la zona se deriva de este mapa.
 *
 * @return array<string,array<string,mixed>>
 */
declare(strict_types=1);

$zonas = [
    'noroeste' => [
        'nombre'      => 'Noroeste',
        'slug'        => 'noroeste',
        'resumen'     => 'Desierto, sierra y grandes distritos de cobre, oro y plata.',
        'descripcion' => 'Sonora, Chihuahua, Sinaloa, Durango y las dos Baja Californias concentran minería metálica de gran escala, además de barita, arcillas, sílice y agregados para la costa del Pacífico.',
        'estados'     => ['Baja California', 'Baja California Sur', 'Chihuahua', 'Durango', 'Sinaloa', 'Sonora'],
        'imagen'      => 'noroeste.svg',
        'color'       => '#C98A3B',
        'materiales'  => ['Cobre', 'Oro y plata', 'Barita', 'Arcillas', 'Sílice'],
    ],
    'noreste' => [
        'nombre'      => 'Noreste',
        'slug'        => 'noreste',
        'resumen'     => 'Carbón, fluorita, calizas y corredores industriales.',
        'descripcion' => 'Coahuila, Nuevo León y Tamaulipas combinan minería de carbón y fluorita con calizas, yeso y minerales industriales para cemento, acero, vidrio y fundición.',
        'estados'     => ['Coahuila', 'Nuevo León', 'Tamaulipas'],
        'imagen'      => 'noreste.svg',
        'color'       => '#8A7A62',
        'materiales'  => ['Carbón', 'Fluorita', 'Caliza', 'Yeso', 'Concentrados'],
    ],
    'bajio' => [
        'nombre'      => 'Bajío',
        'slug'        => 'bajio',
        'resumen'     => 'Caolín, bentonita, feldespato y cerámica industrial.',
        'descripcion' => 'Guanajuato, Querétaro, Aguascalientes, San Luis Potosí y Zacatecas forman el corredor cerámico y automotriz del país: caolines, arcillas plásticas, feldespatos, calizas y metales preciosos.',
        'estados'     => ['Aguascalientes', 'Guanajuato', 'Querétaro', 'San Luis Potosí', 'Zacatecas'],
        'imagen'      => 'bajio.svg',
        'color'       => '#8A8F45',
        'materiales'  => ['Caolín', 'Bentonita', 'Feldespatos', 'Arcillas', 'Plata'],
    ],
    'occidente' => [
        'nombre'      => 'Occidente',
        'slug'        => 'occidente',
        'resumen'     => 'Volcanes, costa y arcillas para cerámica y construcción.',
        'descripcion' => 'Jalisco, Michoacán, Colima y Nayarit aportan arcillas, caolín, talco, cal y agregados volcánicos, con logística portuaria hacia Manzanillo y Lázaro Cárdenas.',
        'estados'     => ['Colima', 'Jalisco', 'Michoacán', 'Nayarit'],
        'imagen'      => 'occidente.svg',
        'color'       => '#5F7A54',
        'materiales'  => ['Arcillas', 'Caolín', 'Talco', 'Cal', 'Agregados'],
    ],
    'centro' => [
        'nombre'      => 'Centro',
        'slug'        => 'centro',
        'resumen'     => 'Altiplano, arcillas refractarias y sílice para vidrio.',
        'descripcion' => 'Ciudad de México, Estado de México, Hidalgo, Morelos, Puebla y Tlaxcala concentran consumo industrial y producción de arcillas refractarias, sílice, caolín, tezontle y materiales para fundición y vidrio.',
        'estados'     => ['Ciudad de México', 'Estado de México', 'Hidalgo', 'Morelos', 'Puebla', 'Tlaxcala'],
        'imagen'      => 'centro.svg',
        'color'       => '#8D8576',
        'materiales'  => ['Arcilla refractaria', 'Sílice', 'Caolín', 'Tezontle', 'Caliza'],
    ],
    'sur-sureste' => [
        'nombre'      => 'Sur-Sureste',
        'slug'        => 'sur-sureste',
        'resumen'     => 'Selva, costa y minerales industriales para el sur.',
        'descripcion' => 'Veracruz, Oaxaca, Chiapas, Guerrero, Tabasco, Campeche, Yucatán y Quintana Roo ofrecen barita, calizas, arcillas, zeolitas y agregados, con creciente demanda de proveeduría local.',
        'estados'     => ['Campeche', 'Chiapas', 'Guerrero', 'Oaxaca', 'Quintana Roo', 'Tabasco', 'Veracruz', 'Yucatán'],
        'imagen'      => 'sur-sureste.svg',
        'color'       => '#4F7F6D',
        'materiales'  => ['Barita', 'Caliza', 'Zeolitas', 'Arcillas', 'Agregados'],
    ],
];

return [
    'actualizado' => '2026-11-14',
    'nota'        => 'Agrupación editorial de estados para navegación; no es una división oficial. La zona se deriva del estado del anuncio.',
    'zonas'       => $zonas,
];
