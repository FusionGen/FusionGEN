<?php

declare(strict_types=1);

$routes = (string) file_get_contents(__DIR__ . '/../modules/news/Config/Routes.php');
foreach ([
    "get('news/comments/get/(:num)'",
    "post('news/comments/add/(:num)'",
    "post('news/comments/delete/(:num)'",
    "'permission:news.view_comments'",
    "'permission:news.add_comment'",
    "'permission:news.remove_comment'",
    "'auth'",
] as $expected) {
    if (!str_contains($routes, $expected)) {
        throw new RuntimeException('News comment route protection is incomplete: ' . $expected);
    }
}

$controller = (string) file_get_contents(__DIR__ . '/../modules/news/Controllers/NewsCommentsController.php');
foreach (['validateData(', "'content' => 'required|max_length[255]'", "'confirm' => 'required|in_list[delete]'", 'csrf_token()', 'csrf_hash()', 'isAJAX()'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('News comments must use native CI4 form and response protection: ' . $expected);
    }
}
foreach (['themePageRenderer', 'theme->render(', 'getLocale()'] as $expected) {
    if (!str_contains($controller, $expected)) {
        throw new RuntimeException('Non-AJAX News comments must use the active theme: ' . $expected);
    }
}

$repository = (string) file_get_contents(__DIR__ . '/../modules/news/Infrastructure/NewsCommentRepository.php');
foreach (["->table('comments')", "->table('articles')", 'transStart()', 'transComplete()', "->where('comments !=', -1)", 'FOR UPDATE', "lang('News.accountNumber'"] as $expected) {
    if (!str_contains($repository, $expected)) {
        throw new RuntimeException('News comment persistence is missing its native consistency contract: ' . $expected);
    }
}
if (str_contains($repository, 'CI_Model') || str_contains($controller, 'MX_Controller')) {
    throw new RuntimeException('Native News comments must not retain CI3 controller or model dependencies.');
}

foreach ([
    'application/modules/news/controllers/Comments.php',
    'application/modules/news/controllers/News.php',
    'application/modules/news/models/Comments_model.php',
    'application/modules/news/views/comments.tpl',
    'application/modules/news/views/article_comments.tpl',
    'application/modules/news/views/expand_comments.tpl',
    'application/modules/news/views/articles.tpl',
    'application/modules/news/js/ajax.js',
    'application/modules/news/css/news.css',
] as $legacyPath) {
    if (file_exists(__DIR__ . '/../' . $legacyPath)) {
        throw new RuntimeException('Migrated public News/comment legacy source must be removed: ' . $legacyPath);
    }
}

foreach (['comment.tpl', 'comments.tpl'] as $view) {
    $template = (string) file_get_contents(__DIR__ . '/../modules/news/Views/' . $view);
    if (!str_contains($template, '{$csrf') && $view === 'comments.tpl') {
        throw new RuntimeException('The News comment form must contain a CSRF token.');
    }
}
if (str_contains((string) file_get_contents(__DIR__ . '/../modules/news/Views/comments.tpl'), '<!doctype html>')) {
    throw new RuntimeException('News comments must be a theme-wrapped fragment, not a standalone HTML document.');
}
foreach (['comment.tpl', 'comments.tpl', 'comment_error.tpl'] as $view) {
    if (!is_file(__DIR__ . '/../themes/default/modules/news/' . $view)) {
        throw new RuntimeException('Default theme News comment override is missing: ' . $view);
    }
}

echo "News comments contract passed.\n";
