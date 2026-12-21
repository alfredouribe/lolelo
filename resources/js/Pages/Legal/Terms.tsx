import { usePage } from '@inertiajs/react';

import LegalPage from '@/Components/landing/LegalPage';
import type { SharedPropsData } from '@/types/generated';

/** legal.terms (AC-006-10). Provisional text; product/legal replaces it (Q-006-2). */
export default function Terms() {
    const { appName } = usePage<SharedPropsData>().props;

    return (
        <LegalPage title="Términos y condiciones" updated="20 de diciembre de 2026">
            <p>Al usar {appName} aceptas estos términos. Si no estás de acuerdo, no uses el servicio.</p>

            <h2>El servicio</h2>
            <p>
                {appName} te permite crear widgets con estadísticas públicas de League of Legends para mostrarlos en tu
                transmisión. Los datos vienen de la API de Riot Games y pueden tardar unos minutos en actualizarse o no
                estar disponibles si Riot no responde.
            </p>

            <h2>Tu cuenta</h2>
            <ul>
                <li>Entras con tu cuenta de Google y eres responsable de lo que se haga con ella.</li>
                <li>Puedes crear hasta 20 widgets.</li>
                <li>Puedes borrar tu cuenta cuando quieras desde tu perfil.</li>
            </ul>

            <h2>Uso aceptable</h2>
            <ul>
                <li>No intentes sobrecargar, extraer datos de forma masiva ni eludir los límites del servicio.</li>
                <li>No uses el servicio para acosar o suplantar a otros jugadores.</li>
                <li>Podemos suspender cuentas que incumplan estos términos.</li>
            </ul>

            <h2>Riot Games</h2>
            <p>
                {appName} no está respaldado por Riot Games y no refleja las opiniones de Riot Games ni de nadie
                involucrado oficialmente en la producción o gestión de las propiedades de Riot Games. Riot Games y todas
                las propiedades asociadas son marcas comerciales o marcas registradas de Riot Games, Inc.
            </p>

            <h2>Garantías y responsabilidad</h2>
            <p>
                El servicio se ofrece «tal cual», sin garantía de disponibilidad continua. En la medida que lo permita
                la ley, no somos responsables de daños derivados de su uso o de interrupciones.
            </p>

            <h2>Cambios</h2>
            <p>Podemos actualizar estos términos; publicaremos la fecha de la última versión en esta página.</p>

            <h2>Contacto</h2>
            <p>[CORREO_DE_CONTACTO]</p>
        </LegalPage>
    );
}
