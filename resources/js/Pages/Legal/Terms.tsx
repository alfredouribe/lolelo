import { usePage } from '@inertiajs/react';

import LegalPage, { CONTACT_EMAIL } from '@/Components/landing/LegalPage';
import type { SharedPropsData } from '@/types/generated';

/**
 * legal.terms (AC-006-10, CR-011). Written by engineering from what the service really does; not
 * reviewed by a lawyer. Spanish only for guests (BR-001-2).
 */
export default function Terms() {
    const { appName } = usePage<SharedPropsData>().props;
    const mail = <a href={`mailto:${CONTACT_EMAIL}`}>{CONTACT_EMAIL}</a>;

    return (
        <LegalPage title="Términos y condiciones" updated="21 de diciembre de 2026">
            <p>
                Estos términos regulan el uso de {appName} («el servicio», «nosotros»), disponible en showmelo.site. Al
                crear una cuenta o usar el servicio aceptas estos términos y el{' '}
                <a href="/legal/privacy">Aviso de privacidad</a>. Si no estás de acuerdo, no uses el servicio.
            </p>

            <h2>1. Qué es {appName}</h2>
            <p>
                {appName} te permite crear widgets con tus estadísticas públicas de League of Legends (rango, LP,
                victorias, derrotas, racha y otras) para mostrarlos en tu transmisión con OBS Studio, Streamlabs u otro
                programa que acepte una fuente de navegador. Puedes usar los diseños del sistema o escribir el tuyo con
                HTML y CSS en el modo código.
            </p>
            <p>
                El servicio es gratuito. Si en el futuro agregamos funciones de pago, te lo diremos antes y no
                cambiaremos sin aviso lo que hoy es gratis.
            </p>

            <h2>2. Requisitos y cuenta</h2>
            <ul>
                <li>
                    Debes tener al menos 13 años. Si eres menor de edad, usa el servicio con permiso de tu madre, padre
                    o tutor.
                </li>
                <li>
                    Entras con tu cuenta de Google. Eres responsable de lo que se haga desde tu cuenta; avísanos si
                    crees que alguien más la usa.
                </li>
                <li>Cada cuenta puede tener hasta 20 widgets.</li>
                <li>Puedes borrar tu cuenta cuando quieras desde Perfil → Eliminar cuenta.</li>
            </ul>

            <h2>3. Riot ID y datos del juego</h2>
            <p>
                Cada widget sigue a un jugador por su Riot ID público y su servidor. Solo usamos datos que Riot Games
                publica en su API; nunca te pedimos tu contraseña de Riot ni vinculamos tu cuenta. Puedes crear widgets
                de tu propio Riot ID o del de otros jugadores, siempre que no los uses para hacerte pasar por ellos ni
                para acosarlos.
            </p>
            <p>
                Los datos dependen de Riot Games: pueden tardar unos minutos en actualizarse, mostrarse incompletos o no
                estar disponibles cuando la API de Riot no responde.
            </p>

            <h2>4. URL de tus widgets</h2>
            <p>
                Cada widget tiene una URL secreta para OBS. Quien la tenga puede ver el widget, así que no la compartas
                si no quieres. Puedes regenerarla en cualquier momento desde el editor; la anterior deja de funcionar.
            </p>
            <p>
                Los widgets muestran de vez en cuando, durante unos segundos, el nombre y la dirección de {appName}. Esa
                firma forma parte del servicio gratuito y no se puede quitar.
            </p>

            <h2>5. Modo código y contenido que creas</h2>
            <ul>
                <li>
                    El HTML y el CSS que escribes son tuyos. Nos das permiso de guardarlos, procesarlos y mostrarlos
                    solo para que tu widget funcione.
                </li>
                <li>
                    Tu código se limpia y se ejecuta aislado. No se permite JavaScript ni cargar recursos de otros
                    sitios.
                </li>
                <li>
                    No publiques contenido ilegal, que infrinja derechos de otros, de odio, sexual explícito o que
                    intente engañar a quien ve tu transmisión. Podemos desactivar widgets que lo hagan.
                </li>
            </ul>

            <h2>6. Uso aceptable</h2>
            <p>No puedes:</p>
            <ul>
                <li>intentar sobrecargar el servicio, saltarte sus límites o extraer datos de forma masiva;</li>
                <li>buscar o explotar vulnerabilidades sin avisarnos antes (si encuentras una, escríbenos);</li>
                <li>usar el servicio para acosar, suplantar o exponer a otras personas;</li>
                <li>revender el servicio o presentarlo como propio.</li>
            </ul>
            <p>
                Si incumples estos términos podemos suspender o cerrar tu cuenta. Cuando sea razonable, te avisaremos
                antes y te diremos por qué.
            </p>

            <h2>7. Marca y propiedad intelectual</h2>
            <p>
                El nombre {appName}, su logo, los diseños del sistema y el código del servicio son nuestros. Puedes
                usarlos dentro de tus transmisiones a través de los widgets, pero no copiarlos para otro producto.
            </p>

            <h2>8. Riot Games</h2>
            <p>
                {appName} no está respaldado por Riot Games y no refleja las opiniones de Riot Games ni de nadie
                involucrado oficialmente en la producción o gestión de las propiedades de Riot Games. Riot Games y todas
                las propiedades asociadas son marcas comerciales o marcas registradas de Riot Games, Inc. Los íconos,
                emblemas y demás recursos del juego pertenecen a Riot Games.
            </p>

            <h2>9. Disponibilidad y responsabilidad</h2>
            <p>
                Hacemos lo posible por que el servicio funcione siempre, pero se ofrece «tal cual» y puede tener
                interrupciones, errores o cambios. En la medida que lo permita la ley, no somos responsables de daños
                indirectos ni de pérdidas derivadas de que un widget no se vea o muestre datos desactualizados durante
                una transmisión. Nada de esto limita los derechos que te da la ley de protección al consumidor.
            </p>

            <h2>10. Cambios al servicio y a estos términos</h2>
            <p>
                Podemos cambiar o retirar funciones. Si cambiamos estos términos de forma importante, lo anunciaremos en
                el sitio o por correo antes de que entren en vigor. La fecha de arriba indica la última versión. Si
                sigues usando el servicio después del cambio, aceptas la nueva versión.
            </p>

            <h2>11. Ley aplicable</h2>
            <p>
                Estos términos se rigen por las leyes de los Estados Unidos Mexicanos. Antes de cualquier reclamación,
                escríbenos para intentar resolverlo. Si no llegamos a un acuerdo, serán competentes los tribunales de
                México, salvo que la ley de tu país te dé derecho a otros.
            </p>

            <h2>12. Contacto</h2>
            <p>Para dudas sobre estos términos escríbenos a {mail}.</p>
        </LegalPage>
    );
}
