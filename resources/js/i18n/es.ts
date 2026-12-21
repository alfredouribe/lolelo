/** Spanish UI strings (source of truth for the key set: `en` must have the same keys). */
const es = {
    'app.stubsBanner': 'Datos de ejemplo (APP_STUBS=true)',
    'nav.dashboard': 'Panel',
    'nav.profile': 'Perfil',
    'nav.logout': 'Cerrar sesión',
    'nav.userMenu': 'Menú de usuario',
    'auth.signInWithGoogle': 'Entrar con Google',
    'auth.termsNotice': 'Al continuar aceptas los :terms y el :privacy.',
    'legal.terms': 'Términos',
    'legal.privacy': 'Aviso de privacidad',
    'legal.riotNotice':
        ':app no está respaldado por Riot Games y no refleja las opiniones de Riot Games ni de nadie involucrado oficialmente en la producción o gestión de las propiedades de Riot Games. Riot Games y todas las propiedades asociadas son marcas comerciales o marcas registradas de Riot Games, Inc.',
    'flash.close': 'Cerrar aviso',
    'profile.title': 'Perfil',
    'profile.subtitle': 'Tu nombre visible y el idioma de la interfaz.',
    'profile.name': 'Nombre visible',
    'profile.email': 'Email',
    'profile.emailHint': 'Viene de tu cuenta de Google y no se puede cambiar.',
    'profile.locale': 'Idioma',
    'profile.save': 'Guardar cambios',
    'profile.saving': 'Guardando…',
    'locale.es': 'Español',
    'locale.en': 'English',
    'danger.title': 'Zona peligrosa',
    'danger.description':
        'Elimina tu cuenta y todos tus widgets. Las URLs que tengas en OBS dejarán de funcionar. No se puede deshacer.',
    'danger.open': 'Eliminar mi cuenta',
    'danger.dialogTitle': '¿Eliminar tu cuenta?',
    'danger.confirmLabel': 'Escribe :email para confirmar',
    'danger.cancel': 'Cancelar',
    'danger.confirm': 'Eliminar definitivamente',
    'danger.deleting': 'Eliminando…',
    'sync.updated': 'Actualizado :when',
    'sync.never': 'Aún sin datos de Riot',
    'sync.errorNotFound': 'No encontramos a :riotId en Riot. Edita el widget y búscalo de nuevo.',
    'sync.errorUnavailable': 'Riot no responde; reintentaremos en unos minutos.',
    'sync.refresh': 'Actualizar',
    'sync.refreshIn': 'Actualizar (:seconds s)',
} as const;

export type MessageKey = keyof typeof es;
export type Messages = Record<MessageKey, string>;

export default es satisfies Messages;
