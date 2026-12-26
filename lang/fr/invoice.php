<?php

return [
    'names' => [
        'number' => 'N°',
        'date' => 'Date',
        'seller_name' => 'Nom ou raison sociale',
        'seller_ice' => 'ICE',
        'seller_tax_id' => 'IF',
        'seller_professional_tax' => 'Taxe professionnelle',
        'seller_trade_register' => 'RC',
        'client_name' => 'Nom ou raison sociale',
        'client_address' => 'Adresse',
        'client_ice' => 'ICE',
        'exemption' => 'Exonération ou suspension de TVA',
        'payment' => 'Paiement',
    ],
    'example' => [
        'number' => 'F-2027-014',
        'date' => '2027-01-20',
        'seller_name' => 'Exemple SARL',
        'seller_address' => '1 rue de l’Exemple, Casablanca',
        'seller_ice' => '999000001000075',
        'seller_tax_id' => '99900001',
        'seller_professional_tax' => '99900002',
        'seller_trade_register' => 'Casablanca 999001',
        'client_name' => 'Société Démo',
        'client_address' => '2 avenue du Modèle, Rabat',
        'client_ice' => '999000002000048',
        'exemption' => 'Exonérée de TVA, art. 91 du CGI',
        'payment' => 'Virement, référence VIR-014',
    ],
    'example_lines' => [
        ['description' => 'Création de site internet', 'quantity' => '1', 'price' => '8000.00', 'rate' => 20],
        ['description' => 'Heures de conseil', 'quantity' => '2.5', 'price' => '350.00', 'rate' => 20],
        ['description' => 'Transport du matériel', 'quantity' => '1', 'price' => '149.90', 'rate' => 10],
    ],
];
