<?php

class App
{
    protected $controller = 'HomeController';
    protected $method = 'index';
    protected $params = [];

    public function __construct()
    {
        $url = $this->parseUrl();

        // Check if controller exists (sanitize to prevent path traversal)
        if (isset($url[0]) && preg_match('/^[a-zA-Z0-9_]+$/', $url[0])) {
            $candidate = ucfirst($url[0]) . 'Controller';
            if (file_exists('app/controllers/' . $candidate . '.php')) {
                $this->controller = $candidate;
                unset($url[0]);
            }
        }

        require_once 'app/controllers/' . $this->controller . '.php';
        $controllerClass = $this->controller;
        $this->controller = new $controllerClass;

        // Check if public action method exists directly on the controller (exclude base Controller methods & magic methods)
        if (isset($url[1]) && preg_match('/^[a-zA-Z_][a-zA-Z0-9_]*$/', $url[1])) {
            if (method_exists($this->controller, $url[1])) {
                $refMethod = new ReflectionMethod($this->controller, $url[1]);
                if (
                    $refMethod->isPublic() &&
                    !$refMethod->isConstructor() &&
                    strpos($url[1], '__') !== 0 &&
                    $refMethod->getDeclaringClass()->getName() === $controllerClass
                ) {
                    $this->method = $url[1];
                    unset($url[1]);
                }
            }
        }

        // Get params
        $this->params = $url ? array_values($url) : [];

        // Call callback with array of params
        call_user_func_array([$this->controller, $this->method], $this->params);
    }

    public function parseUrl()
    {
        if (isset($_GET['url']) && $_GET['url'] !== '') {
            return explode('/', filter_var(rtrim($_GET['url'], '/'), FILTER_SANITIZE_URL));
        }
        return [];
    }
}
