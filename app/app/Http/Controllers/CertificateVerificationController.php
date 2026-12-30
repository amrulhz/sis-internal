<?php

namespace App\Http\Controllers;

use App\Models\Certificate;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CertificateVerificationController extends Controller
{
    public function show(string $token): View
    {
        $certificate = $this->findByTokenOrLegacyHash($token);

        abort_if($certificate === null, 404, 'Sertifikat tidak ditemukan.');

        $verifyUrl = route('certificates.verify', ['token' => $certificate->verification_token]);
        $qrSvg = $this->renderQrSvg($verifyUrl);

        return view('certificates.verify', [
            'certificate' => $certificate->toPublicArray(),
            'verifyUrl' => $verifyUrl,
            'qrSvg' => $qrSvg,
        ]);
    }

    public function apiShow(string $token): JsonResponse
    {
        $certificate = $this->findByTokenOrLegacyHash($token);

        if ($certificate === null) {
            return response()->json([
                'found' => false,
                'message' => 'Sertifikat tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'found' => true,
            'data' => $certificate->toPublicArray(),
        ]);
    }

    private function findByTokenOrLegacyHash(string $token): ?Certificate
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }

        $query = Certificate::query()
            ->with(['partner:id,name,nia', 'institution:id,name', 'certificationScheme:id,name', 'fieldOfTest:id,name']);

        if (Str::isUuid($token)) {
            $cert = (clone $query)->where('verification_token', $token)->first();
            if ($cert !== null) {
                return $cert;
            }
        }

        return $query->where('legacy_hash', $token)->first();
    }

    private function renderQrSvg(string $url): string
    {
        $options = new QROptions([
            'outputType' => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel' => QRCode::ECC_M,
            'addQuietzone' => true,
            'scale' => 5,
            'outputBase64' => false,
        ]);

        return (new QRCode($options))->render($url);
    }
}
