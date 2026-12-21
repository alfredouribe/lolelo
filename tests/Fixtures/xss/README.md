# XSS corpus (009, AC-009-15)

Payloads that must come out neutralized from the custom code sanitizers. One payload per block,
blocks separated by a line holding only `%%%%`. `html-*.txt` go to the HTML tab, `css-*.txt` to
the CSS tab. Sources: OWASP XSS Filter Evasion Cheat Sheet, published mXSS write-ups
(DOMPurify bypasses, namespace confusion), SVG/MathML vectors and CSS obfuscation.

Adding a payload never needs a code change: `tests/Feature/CustomCode/XssCorpusTest.php` reads them all.
