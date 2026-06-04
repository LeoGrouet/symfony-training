<?php

namespace App\Controller\API;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class HelloController extends AbstractController
{
  #[Route('/hello', name: 'app_hello')]
  public function _invoke(): JsonResponse
  {
    return $this->json(["message" => "Hello Word"]);
  }
}
