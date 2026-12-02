<?php

namespace Pozo\EvilWife\Portal\Cms\Controller;

use Pozo\EvilWife\Domain\Data\Dao\User\User;
use Pozo\EvilWife\Portal\Cms\Service\TwoFactorSetupService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\MessageDigestPasswordHasher;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_ADMIN')]
class ApiTwoFactorController extends AbstractController
{
    public function __construct(
        private readonly TwoFactorSetupService $twoFactorSetup,
    ) {
    }

    #[Route('/manage/api/security/two-factor', name: 'manage_api_2fa_settings', methods: ['GET'])]
    public function settings(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        $session = $request->getSession();
        $plainBackupCodes = $session->get('evilwife.2fa.backup_codes');
        if ($plainBackupCodes) {
            $session->remove('evilwife.2fa.backup_codes');
        }

        if ($user->isTwoFactorEnabled()) {
            return $this->json([
                'enabled' => true,
                'backupCodes' => $plainBackupCodes,
            ]);
        }

        $pendingSecret = $session->get(TwoFactorSetupService::SESSION_PENDING_SECRET);
        if (!$pendingSecret) {
            $pendingSecret = $this->twoFactorSetup->generateSecret();
            $session->set(TwoFactorSetupService::SESSION_PENDING_SECRET, $pendingSecret);
        }

        $user->totpSecret = $pendingSecret;

        return $this->json([
            'enabled' => false,
            'qrDataUri' => $this->twoFactorSetup->getQrDataUri($user),
            'secret' => $pendingSecret,
            'backupCodes' => null,
        ]);
    }

    #[Route('/manage/api/security/two-factor/enable', name: 'manage_api_2fa_enable', methods: ['POST'])]
    public function enable(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if ($user->isTwoFactorEnabled()) {
            return $this->json(['enabled' => true]);
        }

        $session = $request->getSession();
        $pendingSecret = $session->get(TwoFactorSetupService::SESSION_PENDING_SECRET);
        if (!$pendingSecret) {
            return $this->json(['error' => 'Two-factor setup expired. Please try again.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $payload = json_decode($request->getContent(), true);
        $code = trim((string) (is_array($payload) ? ($payload['auth_code'] ?? '') : ''));
        $user->totpSecret = $pendingSecret;

        if ($code === '' || !$this->twoFactorSetup->checkCode($user, $code)) {
            return $this->json(['error' => 'Invalid authentication code.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->enableTwoFactor($pendingSecret);
        $plainCodes = $user->replaceBackupCodes($this->twoFactorSetup->generateBackupCodes());
        $user->save();

        $session->remove(TwoFactorSetupService::SESSION_PENDING_SECRET);
        $session->set('evilwife.2fa.backup_codes', $plainCodes);

        return $this->json([
            'enabled' => true,
            'backupCodes' => $plainCodes,
            'message' => 'Two-factor authentication is now enabled.',
        ]);
    }

    #[Route('/manage/api/security/two-factor/disable', name: 'manage_api_2fa_disable', methods: ['POST'])]
    public function disable(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user->isTwoFactorEnabled()) {
            return $this->json(['enabled' => false]);
        }

        $payload = json_decode($request->getContent(), true);
        $password = (string) (is_array($payload) ? ($payload['password'] ?? '') : '');
        $legacyHasher = new MessageDigestPasswordHasher('sha512', encodeHashAsBase64: true, iterations: 5000);
        if ($password === '' || !$legacyHasher->verify($user->getPassword(), $password)) {
            return $this->json(['error' => 'Incorrect password.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $user->disableTwoFactor();
        $user->save();
        $request->getSession()->remove(TwoFactorSetupService::SESSION_PENDING_SECRET);

        return $this->json([
            'enabled' => false,
            'message' => 'Two-factor authentication has been disabled.',
        ]);
    }

    #[Route('/manage/api/security/two-factor/regenerate-backup-codes', name: 'manage_api_2fa_regenerate_backup', methods: ['POST'])]
    public function regenerateBackupCodes(Request $request): Response
    {
        /** @var User $user */
        $user = $this->getUser();
        if (!$user->isTwoFactorEnabled()) {
            return $this->json(['error' => 'Two-factor authentication is not enabled.'], Response::HTTP_UNPROCESSABLE_ENTITY);
        }

        $plainCodes = $user->replaceBackupCodes($this->twoFactorSetup->generateBackupCodes());
        $user->save();
        $request->getSession()->set('evilwife.2fa.backup_codes', $plainCodes);

        return $this->json([
            'enabled' => true,
            'backupCodes' => $plainCodes,
            'message' => 'New backup codes generated. Store them somewhere safe.',
        ]);
    }
}
