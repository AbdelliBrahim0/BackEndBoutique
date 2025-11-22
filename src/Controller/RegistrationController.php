<?php

namespace App\Controller;

use App\Service\AuthService;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class RegistrationController extends AbstractController
{
    #[Route('/api/signup', name: 'api_signup', methods: ['POST'])]
    public function register(
        Request $request,
        AuthService $authService,
        JWTTokenManagerInterface $jwtManager
    ): JsonResponse {
        $data = json_decode($request->getContent(), true);
        $res = $authService->newUser($data);

        if(!$res['success']) {
            $statusCode = isset($res['errors']['email']) ? Response::HTTP_CONFLICT : Response::HTTP_BAD_REQUEST;
            $errorMessage = isset($res['errors']['email']) ? 'L\'email fourni est déjà utilisé par un autre compte.' : 'Les données fournies sont invalides.';

            return new JsonResponse([
                'success' => false,
                'message' => $errorMessage,
                'errors' => $res['errors']
            ], $statusCode);
        }

        // Générer le token JWT pour connecter l'utilisateur automatiquement
        $token = $jwtManager->create($res['user']);

        return new JsonResponse([
            'success' => true,
            'message' => 'Utilisateur enregistré avec succès.',
            'token' => $token,
            'user' => [
                'id' => $res['user']->getId(),
                'email' => $res['user']->getEmail(),
                'nom' => $res['user']->getNom(),
                'roles' => $res['user']->getRoles(),
            ]
        ], Response::HTTP_CREATED);
    }
}
