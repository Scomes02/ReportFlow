<?php

namespace App\Mail;

use App\Models\Estudio;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\URL;

class AvisoInformeListo extends Mailable
{
    use SerializesModels;

    public function __construct(public Estudio $estudio)
    {
        $this->estudio->loadMissing(['tipoEstudio.especialidad', 'medico']);
    }

    public function envelope(): Envelope
    {
        $tipo = $this->estudio->tipoEstudio->nombre ?? 'estudio';

        return new Envelope(
            subject: "Tu informe médico está disponible — {$tipo}",
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.aviso-informe-listo',
            with: [
                // Enlace personal, firmado y con vencimiento: el correo no
                // expone el informe completo ni datos clínicos del paciente.
                'urlInforme' => URL::signedRoute(
                    'paciente.informe',
                    ['id' => $this->estudio->id],
                    now()->addDays(7)
                ),
            ],
        );
    }
}
