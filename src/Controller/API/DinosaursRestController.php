<?php

namespace App\Controller\API;

use App\Entity\Dinosaur;
use App\Entity\Species;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
final class DinosaursRestController extends AbstractController
{
  #[Route('/dinosaurs', name: 'app_list_dinosaurs')]
  public function listdinosaurs(ManagerRegistry $doctrine): JsonResponse
  {
    $dinosaurs = $doctrine
      ->getRepository(Dinosaur::class)->findAll();

    $data = [];

    foreach ($dinosaurs as $dinosaur) {
      $item = [
        "name" => $dinosaur->getName(),
        "gender" => $dinosaur->getGender(),
        "age"  => $dinosaur->getAge(),
        "eyeColor" => $dinosaur->getEyesColor(),
        "species" => $dinosaur->getSpecies()->getId(),
      ];

      $data[] = $item;
    }

    return $this->json(["data" => $data]);
  }

  #[Route(
    '/dinosaurs/create',
    name: 'app_create_dinausor',
    methods: ["POST"]
  )]
  public function createDinosaur(ManagerRegistry $doctrine, Request $request): JsonResponse
  {
    $name = $request->getPayload()->get('name');
    $gender = $request->getPayload()->get('gender');
    $age = $request->getPayload()->get('age');
    $eyesColor = $request->getPayload()->get('eyesColor');
    $speciesId = $request->getPayload()->get('speciesId');

    $species = $doctrine
      ->getRepository(Species::class)->find($speciesId);

    $dinosaur = new Dinosaur(
      name: $name,
      gender: $gender,
      age: $age,
      eyesColor: $eyesColor,
      species: $species,
    );

    $em = $doctrine->getManager();
    $em->persist($dinosaur);
    $em->flush();

    return new JsonResponse([
      'message' => 'Dinosaur Created',
      'data' => [
        'dinosaurId' => $dinosaur->getId(),
      ]
    ]);
  }

  #[Route(
    '/dinosaurs/{id}',
    name: 'app_delete_dinausor',
    methods: ["DELETE"],
    requirements: ['id' => '\d+']
  )]
  public function removeDinosaur(string $id, ManagerRegistry $doctrine): Response
  {
    $dinosaur = $doctrine
      ->getRepository(Dinosaur::class)->find($id);

    $em = $doctrine->getManager();
    $em->remove($dinosaur);
    $em->flush();

    return new JsonResponse('Entity deleted');
  }

  #[Route(
    '/dinosaurs/{id}',
    name: 'app_show_dinosaurs',
    methods: ["GET"],
    requirements: ['id' => '\d+']
  )]
  public function showDinosaur(string $id, ManagerRegistry $doctrine): JsonResponse
  {
    $dinosaur = $doctrine
      ->getRepository(Dinosaur::class)->find($id);

    $data = [
      "name" => $dinosaur->getName(),
      "gender" => $dinosaur->getGender(),
      "age"  => $dinosaur->getAge(),
      "eyeColor" => $dinosaur->getEyesColor(),
      "species" => $dinosaur->getSpecies()->getId(),
    ];

    return $this->json(["data" => $data]);
  }
}
