<?php 

namespace Controller;

defined('ROOTPATH') OR exit('Access Denied!');

class Controller
{

	protected function loadModel($model){

		$path = __DIR__ . "/../models/" . $model . ".php";
		if(file_exists($path)){

			include $path;
			return new $model();
		}

		return false;
	}


	protected function view($name, $data = [])
	{
		$filename = __DIR__ . "/../views/" . $name . ".view.php";
		if(file_exists($filename))
		{
			if (is_array($data)) {
				extract($data);
			}
            require_once $filename;
		}else{
			require_once __DIR__ . "/../views/404.view.php";
		}
	}
}