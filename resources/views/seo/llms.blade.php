# {{ $name }}

> {{ $name }} ({{ $base }}) makes League of Legends rank widgets for OBS Studio and Streamlabs. A streamer types their public Riot ID, picks one of {{ $templates }} designs and pastes one URL into a Browser source. The widget then shows their rank, LP, wins/losses, winrate and streak, and updates itself while they play. Free, nothing to install, no Riot password. Slogan: "Your rank. Your style."

{{ $name }} is not endorsed by Riot Games and does not reflect the views or opinions of Riot Games or anyone officially involved in producing or managing Riot Games properties. Riot Games and all associated properties are trademarks or registered trademarks of Riot Games, Inc. It reads Riot Games' public API under its developer policies.

## What it does

- Rank overlay for a stream: emblem, tier and division, LP, wins/losses, winrate, current win or loss streak, summoner icon, level, Riot ID and queue name. The streamer chooses which of these fields to show and, in most designs, their order.
- Updates itself: while the widget is open in OBS, the data refreshes about every minute. The streamer does not touch OBS again.
- Ranked Solo/Duo and Ranked Flex, on every Riot platform: LAN, LAS, NA, BR, EUW, EUNE, TR, RU, ME, KR, JP, OCE, SEA, TW and VN.
- {{ $templates }} system designs, from minimal to themed: Compact line, Card, Emblem only, Vertical, Neon, Esports, Glass, Modular, Clockwork, Abyss, Stripes, Forge, Circuit and Spectral. Each one takes the streamer's colors, font (Inter, Montserrat, Poppins, Roboto Mono, Bebas Neue), size, alignment, name size and a transparent background.
- Code mode (beta): write the widget in HTML and CSS with variables such as {{ '{{' }} rank_label }} or {{ '{{' }} lp }}, with live preview, starters based on every design and a history of the last 20 versions. The code runs sanitized in a sandbox.
- Labels in Spanish or English.
- Every few minutes the widget turns briefly to show "{{ $name }} · {{ parse_url($base, PHP_URL_HOST) }}" so viewers know where it comes from.

## How to use it

1. Sign in with Google at {{ $base }}/ (or try any design first with your Riot ID, no account needed).
2. Create a widget: type your Riot ID (name#tag), pick the server and queue, choose a design and adjust colors and fields.
3. Copy the widget URL and add it to OBS Studio or Streamlabs as a Browser source with the width and height the editor suggests.

Up to 20 widgets per account. Each widget has a secret URL that can be regenerated at any time.

## What it does not do

- It never asks for a Riot password and does not link or verify the Riot account: it only uses the public Riot ID.
- It is not an official Riot Games product.
- Nothing to download or install; it works in any browser source.

## FAQ

- **How do I add it to OBS?** Create your widget, copy its URL and add a "Browser" source with that URL in OBS. The editor tells you the exact size.
- **Is it free?** Yes. Creating and using rank widgets is free.
- **Is it official from Riot?** No. {{ $name }} is not endorsed by Riot Games; it uses Riot Games' public API under its developer policies.
- **Does it work with Streamlabs?** Yes, as a Browser source, the same as in OBS.
- **Which data does it store?** The Google account name, email and photo URL to sign in, and the Riot IDs of the widgets. See the privacy notice.

## En español

{{ $name }} crea widgets de rango de League of Legends para OBS y Streamlabs. Escribes tu Riot ID, eliges uno de {{ $templates }} diseños y pegas una URL como fuente de Navegador. El widget muestra tu rango, LP, victorias y derrotas, winrate y racha, y se actualiza solo mientras juegas. Gratis, sin instalar nada y sin pedir tu contraseña de Riot. No está respaldado por Riot Games.

## Links

- [Home (English)]({{ $base }}/?lang=en): landing page with a live try-it form
- [Inicio (español)]({{ $base }}/?lang=es): la misma página en español
- [Terms and conditions]({{ $base }}/legal/terms) (Spanish)
- [Privacy notice]({{ $base }}/legal/privacy) (Spanish)
- [Sitemap]({{ $base }}/sitemap.xml)
