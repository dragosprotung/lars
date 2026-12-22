<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\App;

return App::config([
    'twig' => [
        'file_name_pattern' => '*.twig',
        'strict_variables' => true,
        // Every form is drawn with the Toolkit's parts.
        'form_themes' => ['@Core/form/theme.html.twig'],
        'paths' => [
            // Components, ours and the Toolkit's, are found from here: <twig:Core:Toolkit:Button />.
            '%kernel.project_dir%/src' => 'src',
            // One namespace per module for its pages: @Home/index.html.twig.
            '%kernel.project_dir%/src/Core/templates' => 'Core',
            // Symfony looks for its error pages under this name, and finds ours first.
            '%kernel.project_dir%/src/Core/templates/error' => 'Twig',
            '%kernel.project_dir%/src/Home/templates' => 'Home',
            '%kernel.project_dir%/src/Tasks/templates' => 'Tasks',
            '%kernel.project_dir%/src/Training/templates' => 'Training',
        ],
    ],
    // Notes are Markdown, drawn by the `markdown_to_html` filter.
    // HTML typed into a note is shown as text and never run, and a link leads only where a web address can.
    'twig_extra' => [
        'commonmark' => [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
        ],
    ],
    // A component's template sits next to its class.
    'twig_component' => [
        'anonymous_template_directory' => '@src/',
        'defaults' => ['Lares\\' => '@src/'],
    ],
]);
