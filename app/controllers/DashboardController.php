<?php

declare(strict_types=1);

require_once __DIR__ . '/../models/DashboardModel.php';

class DashboardController
{
    private DashboardModel $model;

    public function __construct()
    {
        $this->model = new DashboardModel();
    }

    public function index(): void
    {
        $datosPanel = $this->model->obtenerDatosPanel();
        require_once __DIR__ . '/../../views/dashboard/index.php';
    }

    public function resumenJson(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'ok' => true,
            'data' => $this->model->obtenerDatosPanel(),
        ]);
        exit;
    }
}