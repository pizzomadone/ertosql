<?php
/**
 * Disegni d'esempio comuni alle guide nelle varie lingue (guide.xx.php).
 * Ogni guida passa i nomi nella propria lingua; i diagrammi vengono disegnati
 * nel browser da js/pages/diagrams.js.
 */
push_script('js/pages/diagrams.js');

/** Riquadro con il diagramma e la didascalia */
$fig = function (array $model, string $caption): string {
    return '<figure><div class="squared" data-diagram="' . e(json_encode($model, JSON_UNESCAPED_UNICODE)) . '"></div><figcaption>' . e($caption) . '</figcaption></figure>';
};

/**
 * Città–Museo, associazione 1:N.
 * $n: city, city_key, city_name, museum, museum_key, museum_name, rel
 */
$cityMuseum = function (string $notation, array $n, array $cityEnd, array $museumEnd, array $settings = []): array {
    $crow = $notation === 'crow';
    return [
        'notation' => $notation,
        'settings' => $settings,
        'entities' => [
            ['id' => 'c', 'name' => $n['city'], 'x' => 0, 'y' => 0, 'color' => $crow ? 'cyan' : null, 'attributes' => [
                ['id' => 'c1', 'name' => $n['city_key'], 'pk' => true, 'type' => 'INT'],
                ['id' => 'c2', 'name' => $n['city_name'], 'type' => 'VARCHAR(50)', 'required' => true],
            ]],
            ['id' => 'm', 'name' => $n['museum'], 'x' => $crow ? 340 : 380, 'y' => 0, 'color' => $crow ? 'orange' : null, 'attributes' => [
                ['id' => 'm1', 'name' => $n['museum_key'], 'pk' => true, 'type' => 'INT'],
                ['id' => 'm2', 'name' => $n['museum_name'], 'type' => 'VARCHAR(100)', 'required' => true],
            ]],
        ],
        'relationships' => [['id' => 'r', 'name' => $n['rel'], 'ends' => [
            array_merge(['entity' => 'c'], $cityEnd), array_merge(['entity' => 'm'], $museumEnd),
        ]]],
    ];
};

/**
 * Categoria–Film, associazione N:N disegnata a tabelle: mostra la tabella di collegamento.
 * $n: category, category_key, category_name, film, film_key, title, year, rel
 */
$categoryFilm = function (array $n): array {
    return [
        'notation' => 'crow',
        'settings' => ['showTypes' => true],
        'entities' => [
            ['id' => 'k', 'name' => $n['category'], 'x' => 0, 'y' => 0, 'color' => 'yellow', 'attributes' => [
                ['id' => 'k1', 'name' => $n['category_key'], 'pk' => true, 'type' => 'INT'],
                ['id' => 'k2', 'name' => $n['category_name'], 'type' => 'VARCHAR(25)'],
            ]],
            ['id' => 'f', 'name' => $n['film'], 'x' => 520, 'y' => 0, 'color' => 'yellow', 'attributes' => [
                ['id' => 'f1', 'name' => $n['film_key'], 'pk' => true, 'type' => 'INT'],
                ['id' => 'f2', 'name' => $n['title'], 'type' => 'VARCHAR(255)', 'required' => true],
                ['id' => 'f3', 'name' => $n['year'], 'type' => 'INT'],
            ]],
        ],
        'relationships' => [['id' => 'r', 'name' => $n['rel'], 'ends' => [
            ['entity' => 'k', 'min' => 0, 'max' => 'N'], ['entity' => 'f', 'min' => 1, 'max' => 'N'],
        ]]],
    ];
};
