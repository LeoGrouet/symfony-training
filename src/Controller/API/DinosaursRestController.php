<?php

namespace App\Controller\API;

use App\Entity\Dinosaur;
use App\Entity\Species;
use Doctrine\Persistence\ManagerRegistry;
use Exception;
use Nelmio\ApiDocBundle\Attribute\Model;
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
use OpenApi\Attributes as OA;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;

final class DinosaursRestController extends AbstractController
{
  #[Route('/api/dinosaurs', name: 'app_api_list_dinosaurs', methods: Request::METHOD_GET)]
  #[OA\Tag('dinosaurs')]
  #[OA\Parameter(
    name: 'filters',
    in: 'query',
    required: false,
    style: 'deepObject',
    explode: true,
    schema: new OA\Schema(
      type: 'object',
      properties: [
        new OA\Property(property: 'name', type: 'string', example: 'Rex'),
        new OA\Property(property: 'age', type: 'int', example: '10'),
        new OA\Property(property: 'eyesColor', type: 'string', example: 'Blouge')
      ]
    )
  )]
  #[OA\Parameter(
    name: 'sorts',
    in: 'query',
    required: false,
    style: 'deepObject',
    explode: true,
    schema: new OA\Schema(
      type: 'object'
    )
  )]
  #[OA\Response(
    response: Response::HTTP_CREATED,
    description: 'Return all dinosaurs',
    content: new Model(type: Dinosaur::class, groups: ['dinosaurs'])
  )]
  #[OA\Response(
    response: Response::HTTP_BAD_REQUEST,
    description: 'Bad request'
  )]
  public function listdinosaurs(
    ManagerRegistry $doctrine,
    SerializerInterface $serializer,
    Request $request,
    #[MapQueryParameter] ?int $page = 1,
    #[MapQueryParameter] ?int $limit = 10,
    #[MapQueryParameter] ?string $search = '',
  ): JsonResponse {

    $dinosaurs = [];
    $offset = ($page - 1) * $limit;

    $filters = $request->query->all('filters') ?? [];
    $sorts = $request->query->all('sorts') ?? [];

    $dinosaurs = $doctrine
      ->getRepository(Dinosaur::class)
      ->findBy($filters, $sorts, $limit, $offset);

    $data = $serializer->serialize(
      $dinosaurs,
      'json',
      ['groups' => 'dinosaurs'],
    );

    return new JsonResponse($data, json: true);
  }

  #[Route(
    '/api/dinosaurs/create',
    name: 'app_api_create_dinausor',
    methods: Request::METHOD_POST
  )]
  #[OA\Tag('dinosaurs')]
  #[OA\RequestBody(
    required: true,
    content: new OA\JsonContent(
      schema: "DinosaurCreate",
      title: "Dinosaur create",
      description: "Input data for creating a new dinosaur",
      required: ["name", "gender", "speciesId", "age", "eyesColor"],
      properties: [
        new OA\Property(
          property: "name",
          type: "string",
          description: "Name of the dinosaur",
          minLength: 1,
          maxLength: 255,
          example: 'Rex'
        ),
        new OA\Property(
          property: "gender",
          type: "string",
          enum: ["Male", "Female"],
          description: "Gender of the dinosaur",
          example: "Male"
        ),
        new OA\Property(
          property: "speciesId",
          type: "integer",
          description: "ID of the species",
          example: 1
        ),
        new OA\Property(
          property: "age",
          type: "integer",
          description: "Age of the dinosaur",
          exclusiveMinimum: 0,
          example: 10
        ),
        new OA\Property(
          property: "eyesColor",
          type: "string",
          description: "Color of the eyes",
          minLength: 1,
          maxLength: 255,
          example: 'red'
        )
      ]
    )
  )]
  #[OA\Response(
    response: Response::HTTP_BAD_REQUEST,
    description: 'Bad request'
  )]
  #[OA\Response(
    response: Response::HTTP_UNPROCESSABLE_ENTITY,
    description: 'The species ID does not exists'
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
    '/api/dinosaurs/{id}',
    name: 'app_api_delete_dinausor',
    methods: Request::METHOD_DELETE,
    requirements: ['id' => '\d+']
  )]
  #[OA\Tag('dinosaurs')]
  #[OA\Response(
    response: Response::HTTP_OK,
    description: 'Remove a dinosaur',
    content: new Model(type: Dinosaur::class, groups: ['dinosaur'])
  )]
  #[OA\Response(
    response: Response::HTTP_NOT_FOUND,
    description: 'Dinosaur with given ID not found'
  )]
  #[OA\Response(
    response: Response::HTTP_UNPROCESSABLE_ENTITY,
    description: 'An error occured'
  )]
  public function removeDinosaur(
    string $id,
    ManagerRegistry $doctrine,
    SerializerInterface $serializer
  ): Response {

    $dinosaur = $doctrine
      ->getRepository(Dinosaur::class)->find($id);

    if ($dinosaur == null) {
      return new JsonResponse([
        "status" => "error",
        "message" => "Dinosaur with id $id not found",

      ], Response::HTTP_NOT_FOUND);
    }

    try {
      $em = $doctrine->getManager();
      $em->remove($dinosaur);
      $em->flush();
    } catch (Exception $e) {
      return new JsonResponse([
        "status" => "error",
        "message" => "An error occured when saving a dinosaur",
        "context" => $e->getMessage()
      ], Response::HTTP_UNPROCESSABLE_ENTITY);
    }

    $data = $serializer->serialize(
      $dinosaur,
      'json',
      ['groups' => 'deleteDinosaur'],
    );

    return new JsonResponse($data, json: true);
  }

  #[Route(
    '/api/dinosaurs/{id}',
    name: 'app_api_show_dinosaurs',
    methods: Request::METHOD_GET,
    requirements: ['id' => '\d+']
  )]
  #[OA\Tag('dinosaurs')]
  #[OA\Response(
    response: Response::HTTP_OK,
    description: 'Show a dinosaur',
    content: new Model(type: Dinosaur::class, groups: ['dinosaur'])
  )]
  #[OA\Response(
    response: Response::HTTP_NOT_FOUND,
    description: 'Dinosaur with given ID not found'
  )]
  public function showDinosaur(string $id, ManagerRegistry $doctrine, SerializerInterface $serializer): JsonResponse
  {
    $dinosaur = $doctrine
      ->getRepository(Dinosaur::class)->find($id);

    if ($dinosaur == null) {
      return new JsonResponse([
        "status" => "error",
        "message" => "Dinosaur with id $id not found",

      ], Response::HTTP_NOT_FOUND);
    }

    $data = $serializer->serialize(
      $dinosaur,
      'json',
      ['groups' => 'dinosaur'],
    );

    return new JsonResponse($data, json: true);
  }
}
