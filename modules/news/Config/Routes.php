<?php

namespace Modules\News\Config;

use CodeIgniter\Router\RouteCollection;
use FusionGen\Modules\Routes\ModuleRouteProvider;

final class Routes implements ModuleRouteProvider
{
    public function register(RouteCollection $routes): void
    {
        $options = ['filter' => 'permission:news.view'];
        $routes->get('/', 'Modules\\News\\Controllers\\NewsController::index', $options + ['as' => 'news.home']);
        $routes->get('news', 'Modules\\News\\Controllers\\NewsController::index', $options + ['as' => 'news.index']);
        $routes->get('news/rss', 'Modules\\News\\Controllers\\NewsFeedController::index', $options + ['as' => 'news.rss']);
        $routes->get('news/(:num)', 'Modules\\News\\Controllers\\NewsController::show/$1', $options + ['as' => 'news.show']);
        $routes->get('news/comments/get/(:num)', 'Modules\\News\\Controllers\\NewsCommentsController::index/$1', ['filter' => 'permission:news.view_comments', 'as' => 'news.comments.index']);
        $routes->post('news/comments/add/(:num)', 'Modules\\News\\Controllers\\NewsCommentsController::create/$1', ['filter' => ['auth', 'permission:news.add_comment'], 'as' => 'news.comments.create']);
        $routes->post('news/comments/delete/(:num)', 'Modules\\News\\Controllers\\NewsCommentsController::delete/$1', ['filter' => ['auth', 'permission:news.remove_comment'], 'as' => 'news.comments.delete']);
        $routes->get('news/admin', 'Modules\\News\\Controllers\\NewsAdminController::index', ['filter' => ['auth', 'permission:news.manage'], 'as' => 'news.admin.index']);
        $routes->get('news/admin/new', 'Modules\\News\\Controllers\\NewsAdminController::createForm', ['filter' => ['auth', 'permission:news.create'], 'as' => 'news.admin.create_form']);
        $routes->post('news/admin', 'Modules\\News\\Controllers\\NewsAdminController::create', ['filter' => ['auth', 'permission:news.create'], 'as' => 'news.admin.create']);
        $routes->get('news/admin/(:num)', 'Modules\\News\\Controllers\\NewsAdminController::editForm/$1', ['filter' => ['auth', 'permission:news.edit'], 'as' => 'news.admin.edit_form']);
        $routes->post('news/admin/(:num)', 'Modules\\News\\Controllers\\NewsAdminController::update/$1', ['filter' => ['auth', 'permission:news.edit'], 'as' => 'news.admin.update']);
        $routes->post('news/admin/(:num)/delete', 'Modules\\News\\Controllers\\NewsAdminController::delete/$1', ['filter' => ['auth', 'permission:news.delete'], 'as' => 'news.admin.delete']);
    }
}
