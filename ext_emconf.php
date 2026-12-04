<?php

/**
 * This file is part of the package netresearch/nr-textdb.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 * SPDX-FileCopyrightText: Lufox Digital GmbH
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

$EM_CONF[$_EXTKEY] = [
    'title'          => 'TextDB',
    'description'    => 'Database-backed translations for frontend strings: editors translate in the backend, ViewHelpers create missing entries, XLIFF import and export.',
    'category'       => 'module',
    'author'         => 'Thomas Schöne, Axel Seemann, Tobias Hein, Rico Sonntag',
    'author_email'   => 'thomas.schoene@lufox.de, axel.seemann@lufox.de, tobias.hein@lufox.de, rico.sonntag@lufox.de',
    'author_company' => 'Lufox Digital GmbH',
    'state'          => 'stable',
    'version'        => '4.2.0',
    'constraints'    => [
        'depends' => [
            'typo3' => '14.3.0-14.99.99',
        ],
        'conflicts' => [
        ],
        'suggests' => [
        ],
    ],
];
