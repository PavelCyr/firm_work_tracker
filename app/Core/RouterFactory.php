<?php

declare(strict_types=1);

namespace App\Core;

use Nette;
use Nette\Application\Routers\RouteList;


final class RouterFactory
{
	use Nette\StaticClass;

	public static function createRouter(): RouteList
	{
		$router = new RouteList;

		// Default route
		$router->addRoute('', 'Front:Dashboard:default');

		// Admin modul
		$router->addRoute('admin', 'Admin:Adminpage:default');

		// Admin users
		$router->addRoute('admin/users', 'Admin:User:default');
		$router->addRoute('admin/user/edit', 'Admin:User:edit');
		$router->addRoute('admin/user/edit/<id>', 'Admin:User:edit');

		// Admin clients
		$router->addRoute('admin/clients', 'Admin:Client:default');
		$router->addRoute('admin/client/edit', 'Admin:Client:edit');
		$router->addRoute('admin/client/edit/<id>', 'Admin:Client:edit');

		// Admin works
		$router->addRoute('admin/works', 'Admin:Work:default');
		$router->addRoute('admin/work/edit', 'Admin:Work:edit');
		$router->addRoute('admin/work/edit/<id>', 'Admin:Work:edit');

		// Front sign
		$router->addRoute('sign/in', 'Front:Sign:in');
		$router->addRoute('sign/up', 'Front:Sign:up');
		$router->addRoute('sign/out', 'Front:Sign:out');

		// Front Client
		$router->addRoute('clients', 'Front:Client:default');
		$router->addRoute('client/edit', 'Front:Client:edit');
		$router->addRoute('client/edit/<id>', 'Front:Client:edit');

		// Front Work
		$router->addRoute('works', 'Front:Work:default');
		$router->addRoute('work/edit', 'Front:Work:edit');
		$router->addRoute('work/edit/<id>', 'Front:Work:edit');

		// Front Report
		$router->addRoute('reports', 'Front:Report:default');
		$router->addRoute('report/create', 'Front:Report:create');
		$router->addRoute('view/<id>', 'Front:Report:view');

		// Front profile
		$router->addRoute('settings', 'Front:Profile:settings');

		// Admin modul
		$adminRouter = new RouteList('Admin');
		$adminRouter->addRoute('admin/<presenter>/<action>[/<id>]', 'Adminpage:default');
		$router->add($adminRouter);

		// Front modul
		$frontRouter = new RouteList('Front');
		$frontRouter->addRoute('front/<presenter>/<action>[/<id>]', 'Dashboard:default');
		$router->add($frontRouter);

		return $router;
	}
}
