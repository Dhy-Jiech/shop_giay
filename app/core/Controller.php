<?php

class Controller
{
    // Load model
    public function model($model)
    {
        require_once 'app/models/' . $model . '.php';
        return new $model();
    }

    // Load view
    public function view($view, $data = [])
    {
        if (file_exists('app/views/' . $view . '.php')) {
            extract($data);
            require 'app/views/' . $view . '.php';
        }
        else {
            die('View does not exist.');
        }
    }

    public function redirect($url)
    {
        $base = '/shop_giay';
        header('Location: ' . $base . '/' . ltrim($url, '/'));
        exit();
    }
}
