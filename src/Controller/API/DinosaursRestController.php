<?php

namespace App\Controller\API;

use App\Entity\Dinosaur;
use App\Entity\Species;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Serializer\SerializerInterface;
use Opis\JsonSchema\{
  Validator,
  ValidationResult,
  Errors\ErrorFormatter,
};

#[Route('/api')]
final class DinosaursRestController extends AbstractController
{
  #[Route('/dinosaurs', name: 'app_api_list_dinosaurs')]
  public function listdinosaurs(ManagerRegistry $doctrine, SerializerInterface $serializer): JsonResponse
  {
    $dinosaurs = $doctrine
      ->getRepository(Dinosaur::class)->findAll();

    $data = $serializer->serialize(
      $dinosaurs,
      'json',
      ['groups' => 'dinosaurs'],
    );

    return new JsonResponse($data, json: true);
  }

  #[Route(
    '/dinosaurs/create',
    name: 'app_api_create_dinausor',
    methods: ["POST"]
  )]
  public function createDinosaur(
    ManagerRegistry $doctrine,
    Request $request,
    SerializerInterface $serializer,
    #[Autowire('%kernel.project_dir%/jsonSchema')]
    string $jsonSchemaDir
  ): JsonResponse {
    $payloadData = json_decode($request->getContent(), flags: JSON_THROW_ON_ERROR);
    $validator = new Validator();
    $validator->resolver()->registerPrefix('http://localhost/api', $jsonSchemaDir);

    $result = $validator->validate($payloadData, 'http://localhost/api/dinosaur/create.json');

    if ($result->isValid() === false) {
      // return the validation errors
      return new JsonResponse([
        'message' => 'Dinosaur creation failed',
        'errors' => (new ErrorFormatter())->format($result->error())
      ], Response::HTTP_BAD_REQUEST);
    }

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

    $data = $serializer->serialize(
      $dinosaur,
      'json',
      ['groups' => 'createDinosaur'],
    );

    return new JsonResponse($data, status: Response::HTTP_CREATED, json: true);
  }

  #[Route(
    '/dinosaurs/{id}',
    name: 'app_api_delete_dinausor',
    methods: ["DELETE"],
    requirements: ['id' => '\d+']
  )]
  public function removeDinosaur(string $id, ManagerRegistry $doctrine, SerializerInterface $serializer): Response
  {
    $dinosaur = $doctrine
      ->getRepository(Dinosaur::class)->find($id);

    $em = $doctrine->getManager();
    $em->remove($dinosaur);
    $em->flush();

    $data = $serializer->serialize(
      $dinosaur,
      'json',
      ['groups' => 'deleteDinosaur'],
    );

    return new JsonResponse($data, json: true);
  }

  #[Route(
    '/dinosaurs/{id}',
    name: 'app_api_show_dinosaurs',
    methods: ["GET"],
    requirements: ['id' => '\d+']
  )]
  public function showDinosaur(string $id, ManagerRegistry $doctrine, SerializerInterface $serializer): JsonResponse
  {
    $dinosaur = $doctrine
      ->getRepository(Dinosaur::class)->find($id);

    $data = $serializer->serialize(
      $dinosaur,
      'json',
      ['groups' => 'dinosaur'],
    );

    return new JsonResponse($data, json: true);
  }
}
