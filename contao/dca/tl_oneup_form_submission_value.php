<?php

declare(strict_types=1);

use Contao\DataContainer;
use Contao\DC_Table;
use Doctrine\DBAL\Platforms\AbstractMySQLPlatform;
use Doctrine\DBAL\Types\Types;

$GLOBALS['TL_DCA']['tl_oneup_form_submission_value'] = [
    'config' => [
        'dataContainer' => DC_Table::class,
        'ptable' => 'tl_oneup_form_submission',
        'closed' => true,
        'notEditable' => true,
        'notDeletable' => true,
        'notCopyable' => true,
        'notSortable' => true,
        'sql' => [
            'keys' => [
                'id' => 'primary',
                'pid' => 'index',
            ],
        ],
    ],

    'list' => [
        'sorting' => [
            'mode' => DataContainer::MODE_PARENT,
            // Sorting by step first makes Contao show a group header per step
            'fields' => ['step', 'sorting'],
            'headerFields' => ['tstamp', 'pid'],
            'panelLayout' => '',
        ],
        'label' => [
            'fields' => ['label'],
            'format' => '%s',
        ],
        'operations' => [],
    ],

    'fields' => [
        'id' => [
            'sql' => [
                'type' => Types::INTEGER,
                'unsigned' => true,
                'autoIncrement' => true,
            ],
        ],
        'pid' => [
            'foreignKey' => 'tl_oneup_form_submission.id',
            'sql' => [
                'type' => Types::INTEGER,
                'unsigned' => true,
            ],
            'relation' => [
                'type' => 'belongsTo',
                'load' => 'lazy',
            ],
        ],
        'tstamp' => [
            'sql' => [
                'type' => Types::INTEGER,
                'unsigned' => true,
                'default' => 0,
            ],
        ],
        'sorting' => [
            'sql' => [
                'type' => Types::INTEGER,
                'unsigned' => true,
                'default' => 0,
            ],
        ],
        'step' => [
            'sql' => [
                'type' => Types::INTEGER,
                'unsigned' => true,
                'default' => 0,
            ],
        ],
        'stepLabel' => [
            'sql' => [
                'type' => Types::STRING,
                'default' => '',
            ],
        ],
        'label' => [
            'sql' => [
                'type' => Types::TEXT,
                'notnull' => false,
            ],
        ],
        'type' => [
            'sql' => [
                'type' => Types::STRING,
                'length' => 64,
                'default' => '',
            ],
        ],
        'value' => [
            'sql' => [
                'type' => Types::TEXT,
                'length' => AbstractMySQLPlatform::LENGTH_LIMIT_MEDIUMTEXT,
                'notnull' => false,
            ],
        ],
    ],
];
