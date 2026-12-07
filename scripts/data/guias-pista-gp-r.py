# Genera scripts/data/guias-pista-gp-r-2026-12-07.json: 3 guías del blog para quien busca
# repuestos de su AGV Pista GP R, escritas a mano en español (campo principal), inglés y
# portugués (translations). Correr: python3 scripts/data/guias-pista-gp-r.py
import json
from pathlib import Path

IMG = "https://api.fathermotosport.com/storage/products/"
L = {"es": "", "en": "/en", "pt": "/pt"}


def parts(loc):
    return f'{L[loc]}/agv-pista-gp-r-parts'


def prod(loc, slug):
    return f'{L[loc]}/product/{slug}'


def a(href, text):
    return f'<a href="{href}">{text}</a>'


# ---------------------------------------------------------------------------------------
# 1. Cómo cambiar el alerón
# ---------------------------------------------------------------------------------------
def guia_aleron(loc):
    P, S = parts(loc), "aleron-de-casco-agv-pista-gp-r-gp-rr-corsa-r-transparente"
    if loc == "es":
        return {
            "title": "Cómo cambiar el alerón del AGV Pista GP R paso a paso",
            "excerpt": "Un alerón roto no es motivo para jubilar tu Pista GP R. Te explicamos cómo identificar tu modelo, quitar el alerón dañado y montar el nuevo sin dañar la calota.",
            "content": f"""<p>El alerón trasero es la pieza que más sufre en un AGV Pista GP R: un golpe al dejar el casco, una caída en el garaje o el desgaste de los tornillos bastan para romperlo. La buena noticia es que se cambia en casa, en unos minutos y sin herramientas especiales.</p>
<h2>1. Confirma el modelo de tu casco</h2>
<p>Pista GP R, Pista GP RR y Corsa R se parecen mucho, pero no todos los alerones encajan en los tres. Busca la etiqueta interior, debajo del acolchado de la nuca o junto a la correa: ahí figuran el modelo y la talla. Compara ese modelo con el que indica el nombre del repuesto antes de comprar.</p>
<h2>2. Quita el alerón dañado</h2>
<ul><li>Apoya el casco boca abajo sobre una toalla para no rayar la pintura.</li><li>Afloja los tornillos del alerón con un destornillador que calce justo en la cabeza del tornillo, sin forzar.</li><li>Retira el alerón con cuidado y guarda los tornillos si están en buen estado.</li></ul>
<h2>3. Limpia y monta el nuevo</h2>
<ul><li>Limpia la zona con un paño húmedo y sécala.</li><li>Presenta el alerón nuevo y alinea los orificios con los de la calota.</li><li>Coloca todos los tornillos a mano antes de apretar ninguno.</li><li>Aprieta poco a poco y en cruz, hasta que el alerón quede firme. No aprietes de más: puedes fisurar el alerón o dañar la calota.</li></ul>
<h2>4. Revisa antes de salir</h2>
<p>Mueve el alerón con la mano: no debe tener juego ni hacer ruido. Si al desmontar viste fisuras en la calota, el problema ya no es el alerón: un casco con la calota dañada debe reemplazarse.</p>
<h2>¿Qué alerón elegir?</h2>
<p>Si quieres el aspecto original, el {a(prod(loc, S), "alerón transparente compatible con Pista GP R / GP RR / Corsa R")} es la opción más discreta. Si prefieres darle otro carácter al casco, tenemos alerones decorados con las pinturas de Rossi, Mir y los equipos de MotoGP. Todos están en la página de {a(P, "repuestos para AGV Pista GP R")}.</p>
<p><em>Repuestos compatibles. FatherMotoSport no es distribuidor oficial de AGV; AGV y Pista GP R son marcas de sus dueños.</em></p>""",
        }
    if loc == "en":
        return {
            "title": "How to Replace the Spoiler on an AGV Pista GP R (Step by Step)",
            "excerpt": "A broken spoiler is no reason to retire your Pista GP R. Here's how to identify your model, remove the damaged spoiler and fit a new one without harming the shell.",
            "content": f"""<p>The rear spoiler is the part that takes the most abuse on an AGV Pista GP R: a knock when you set the helmet down, a drop in the garage or worn screws are all it takes to break it. The good news is that you can replace it at home in a few minutes, with no special tools.</p>
<h2>1. Confirm your helmet model</h2>
<p>The Pista GP R, Pista GP RR and Corsa R look very similar, but not every spoiler fits all three. Check the label inside the helmet, under the neck roll or next to the chin strap: it shows the model and size. Match that model with the one listed in the part name before you buy.</p>
<h2>2. Remove the damaged spoiler</h2>
<ul><li>Rest the helmet upside down on a towel so you don't scratch the paint.</li><li>Undo the spoiler screws with a screwdriver that fits the screw head snugly, without forcing it.</li><li>Lift the spoiler off carefully and keep the screws if they are in good condition.</li></ul>
<h2>3. Clean and fit the new one</h2>
<ul><li>Wipe the area with a damp cloth and let it dry.</li><li>Offer up the new spoiler and line up its holes with the ones in the shell.</li><li>Start every screw by hand before tightening any of them.</li><li>Tighten gradually in a cross pattern until the spoiler sits firm. Don't overtighten: you can crack the spoiler or damage the shell.</li></ul>
<h2>4. Check it before you ride</h2>
<p>Wiggle the spoiler by hand: it shouldn't move or rattle. If you saw cracks in the shell while it was apart, the spoiler is no longer the issue: a helmet with a damaged shell must be replaced.</p>
<h2>Which spoiler should you choose?</h2>
<p>For a stock look, the {a(prod(loc, S), "clear spoiler compatible with the Pista GP R / GP RR / Corsa R")} is the most discreet choice. If you'd rather give your helmet a new character, we carry spoilers in Rossi, Mir and MotoGP team liveries. You'll find them all on our {a(P, "AGV Pista GP R parts")} page.</p>
<p><em>Compatible parts. FatherMotoSport is not an authorized AGV dealer; AGV and Pista GP R are trademarks of their respective owners.</em></p>""",
        }
    return {
        "title": "Como trocar o aerofólio do AGV Pista GP R passo a passo",
        "excerpt": "Um aerofólio quebrado não é motivo para aposentar seu Pista GP R. Veja como identificar o modelo, tirar o aerofólio danificado e instalar o novo sem estragar o casco.",
        "content": f"""<p>O aerofólio traseiro é a peça que mais sofre num AGV Pista GP R: uma batida ao apoiar o capacete, uma queda na garagem ou parafusos gastos bastam para quebrá-lo. A boa notícia é que dá para trocar em casa, em poucos minutos e sem ferramentas especiais.</p>
<h2>1. Confirme o modelo do capacete</h2>
<p>Pista GP R, Pista GP RR e Corsa R são muito parecidos, mas nem todo aerofólio serve nos três. Procure a etiqueta interna, sob o forro da nuca ou junto à jugular: ali aparecem o modelo e o tamanho. Compare esse modelo com o que está no nome da peça antes de comprar.</p>
<h2>2. Tire o aerofólio danificado</h2>
<ul><li>Apoie o capacete de cabeça para baixo sobre uma toalha para não riscar a pintura.</li><li>Solte os parafusos com uma chave que encaixe certinho na cabeça do parafuso, sem forçar.</li><li>Retire o aerofólio com cuidado e guarde os parafusos se estiverem em bom estado.</li></ul>
<h2>3. Limpe e instale o novo</h2>
<ul><li>Limpe a área com um pano úmido e deixe secar.</li><li>Encaixe o aerofólio novo alinhando os furos com os do casco.</li><li>Coloque todos os parafusos à mão antes de apertar qualquer um.</li><li>Aperte aos poucos e em cruz até o aerofólio ficar firme. Não aperte demais: pode trincar o aerofólio ou danificar o casco.</li></ul>
<h2>4. Confira antes de rodar</h2>
<p>Mexa o aerofólio com a mão: ele não deve ter folga nem fazer barulho. Se ao desmontar você viu trincas no casco, o problema já não é o aerofólio: um capacete com o casco danificado deve ser substituído.</p>
<h2>Qual aerofólio escolher?</h2>
<p>Para o visual original, o {a(prod(loc, S), "aerofólio transparente compatível com Pista GP R / GP RR / Corsa R")} é a opção mais discreta. Se preferir dar outra cara ao capacete, temos aerofólios com as pinturas de Rossi, Mir e das equipes da MotoGP. Estão todos na página de {a(P, "peças para AGV Pista GP R")}.</p>
<p><em>Peças compatíveis. A FatherMotoSport não é revendedora oficial AGV; AGV e Pista GP R são marcas de seus donos.</em></p>""",
    }


# ---------------------------------------------------------------------------------------
# 2. Qué pieza le queda a cada modelo
# ---------------------------------------------------------------------------------------
def guia_compat(loc):
    P = parts(loc)
    V = prod(loc, "visor-pista-agv-gp-rgp-rrcorsa-r")
    M = prod(loc, "mecanismo-de-bloqueo-de-visera-pista-gp-rgp-rrcorsa-r")
    C = prod(loc, "almuadilla-agv-crown-pad-pista-gp-rgp-rr-corsa-r")
    B = prod(loc, "bolts-agv-pista-gp-r-rr-corsa-corsa-r-pista-gp-rrs")
    if loc == "es":
        return {
            "title": "AGV Pista GP R, GP RR o Corsa R: qué repuestos le quedan a tu casco",
            "excerpt": "Los tres cascos se parecen, pero no comparten todas las piezas. Así identificas tu modelo y eliges la visera, el mecanismo o el alerón correcto a la primera.",
            "content": f"""<p>Pedir un repuesto equivocado es la forma más rápida de perder tiempo y dinero. El Pista GP R, el Pista GP RR y el Corsa R pertenecen a la misma familia de cascos de AGV, pero no todas sus piezas son intercambiables.</p>
<h2>Cómo saber qué casco tienes</h2>
<p>No te fíes de la decoración: la misma pintura existe en varios modelos. Busca la etiqueta interior, bajo el acolchado de la nuca o junto a la correa, donde figuran el modelo, la talla y la fecha de fabricación. Si la etiqueta ya no se lee, envíanos fotos del interior y de la parte trasera por WhatsApp y te ayudamos a identificarlo.</p>
<h2>Qué piezas comparten</h2>
<ul><li><strong>Visera y mecanismos:</strong> la {a(V, "visera")}, el {a(M, "mecanismo de bloqueo")}, el kit de pivote, el botón de cierre y el deflector de nariz que vendemos indican en su nombre que son compatibles con Pista GP R, GP RR y Corsa R.</li><li><strong>Interior:</strong> la {a(C, "almohadilla superior (crown pad)")} también está indicada para los tres.</li><li><strong>Tornillería:</strong> el {a(B, "kit de tornillos")} sirve además para Corsa y Pista GP RRS.</li></ul>
<h2>Dónde está la diferencia: los alerones</h2>
<p>El alerón es la pieza que más cambia entre modelos. La propia AGV vende alerones distintos según el casco, así que revisa siempre el nombre del repuesto. Nuestros alerones decorados (Soleluna, Winter Test, Joan Mir, Ducati, Yamaha) están hechos para el Pista GP R; los lisos indican en su nombre si sirven también para GP RR y Corsa R.</p>
<h2>Regla rápida</h2>
<p>Si el nombre del repuesto menciona tu modelo, es compatible. Si no lo menciona, pregúntanos antes de comprar. Todas las piezas, agrupadas por tipo y con su compatibilidad, están en la página de {a(P, "repuestos para AGV Pista GP R")}.</p>
<p><em>Repuestos compatibles. FatherMotoSport no es distribuidor oficial de AGV; AGV, Pista GP R, Pista GP RR y Corsa R son marcas de sus dueños.</em></p>""",
        }
    if loc == "en":
        return {
            "title": "AGV Pista GP R vs GP RR vs Corsa R: Which Parts Fit Your Helmet?",
            "excerpt": "These three helmets look alike, but they don't share every part. Here's how to identify yours and order the right visor, ratchet or spoiler the first time.",
            "content": f"""<p>Ordering the wrong part is the fastest way to lose time and money. The Pista GP R, Pista GP RR and Corsa R belong to the same AGV helmet family, but not all of their parts are interchangeable.</p>
<h2>How to tell which helmet you have</h2>
<p>Don't go by the paint job: the same livery exists on several models. Look for the label inside the helmet, under the neck roll or next to the chin strap, which shows the model, size and manufacturing date. If the label is no longer readable, send us photos of the inside and the back on WhatsApp and we'll help you identify it.</p>
<h2>Parts they share</h2>
<ul><li><strong>Visor and mechanisms:</strong> the {a(V, "visor")}, {a(M, "visor locking mechanism")}, pivot kit, lock button and nose deflector we sell all list Pista GP R, GP RR and Corsa R compatibility in their names.</li><li><strong>Interior:</strong> the {a(C, "crown pad")} is listed for all three as well.</li><li><strong>Hardware:</strong> the {a(B, "bolt kit")} also fits the Corsa and Pista GP RRS.</li></ul>
<h2>Where they differ: spoilers</h2>
<p>The spoiler is the part that changes most between models. AGV itself sells different spoilers depending on the helmet, so always check the part name. Our livery spoilers (Soleluna, Winter Test, Joan Mir, Ducati, Yamaha) are made for the Pista GP R; the plain ones state in their names whether they also fit the GP RR and Corsa R.</p>
<h2>Quick rule</h2>
<p>If the part name mentions your model, it fits. If it doesn't, ask us before you buy. Every part, grouped by type with its fitment, is on our {a(P, "AGV Pista GP R parts")} page.</p>
<p><em>Compatible parts. FatherMotoSport is not an authorized AGV dealer; AGV, Pista GP R, Pista GP RR and Corsa R are trademarks of their respective owners.</em></p>""",
        }
    return {
        "title": "AGV Pista GP R, GP RR ou Corsa R: quais peças servem no seu capacete",
        "excerpt": "Os três capacetes são parecidos, mas não dividem todas as peças. Veja como identificar o seu e escolher a viseira, a trava ou o aerofólio certo de primeira.",
        "content": f"""<p>Pedir a peça errada é o jeito mais rápido de perder tempo e dinheiro. Pista GP R, Pista GP RR e Corsa R são da mesma família de capacetes da AGV, mas nem todas as peças são intercambiáveis.</p>
<h2>Como saber qual capacete você tem</h2>
<p>Não vá pela pintura: a mesma pintura existe em vários modelos. Procure a etiqueta interna, sob o forro da nuca ou junto à jugular, com o modelo, o tamanho e a data de fabricação. Se a etiqueta não dá mais para ler, mande fotos do interior e da traseira pelo WhatsApp que ajudamos a identificar.</p>
<h2>Peças em comum</h2>
<ul><li><strong>Viseira e mecanismos:</strong> a {a(V, "viseira")}, a {a(M, "trava da viseira")}, o kit pivô, o botão de trava e o defletor de nariz que vendemos indicam no nome a compatibilidade com Pista GP R, GP RR e Corsa R.</li><li><strong>Forro:</strong> o {a(C, "forro superior (crown pad)")} também é indicado para os três.</li><li><strong>Parafusos:</strong> o {a(B, "kit de parafusos")} serve ainda no Corsa e no Pista GP RRS.</li></ul>
<h2>Onde está a diferença: os aerofólios</h2>
<p>O aerofólio é a peça que mais muda entre modelos. A própria AGV vende aerofólios diferentes conforme o capacete, então confira sempre o nome da peça. Nossos aerofólios decorados (Soleluna, Winter Test, Joan Mir, Ducati, Yamaha) são feitos para o Pista GP R; os lisos informam no nome se servem também no GP RR e no Corsa R.</p>
<h2>Regra rápida</h2>
<p>Se o nome da peça cita o seu modelo, é compatível. Se não cita, pergunte antes de comprar. Todas as peças, agrupadas por tipo e com a compatibilidade, estão na página de {a(P, "peças para AGV Pista GP R")}.</p>
<p><em>Peças compatíveis. A FatherMotoSport não é revendedora oficial AGV; AGV, Pista GP R, Pista GP RR e Corsa R são marcas de seus donos.</em></p>""",
    }


# ---------------------------------------------------------------------------------------
# 3. Alerones decorados
# ---------------------------------------------------------------------------------------
LIVERIES = [
    ("aleron-de-casco-agv-pista-gp-r-soleluna-2019", "Soleluna 2019"),
    ("aleron-de-casco-agv-pista-gp-r-soleluna-2022", "Soleluna 2022"),
    ("aleron-de-casco-agv-pista-gp-r-winter-test", "Winter Test"),
    ("aleron-de-casco-agv-pista-gp-r-missano-2-2021", "Misano 2 2021"),
    ("aleron-de-casco-agv-pista-gp-r-joan-mir", "Joan Mir"),
    ("aleron-de-casco-agv-gp-r-ducati-v4s", "Ducati V4S"),
    ("aleron-de-casco-agv-pista-gp-r-yamaha-r1m", "Yamaha R1M"),
]


def guia_liveries(loc):
    P = parts(loc)
    lista = "".join(f"<li>{a(prod(loc, s), n)}</li>" for s, n in LIVERIES)
    if loc == "es":
        return {
            "title": "Alerones decorados para AGV Pista GP R: Soleluna, Winter Test y más",
            "excerpt": "AGV vende el alerón de repuesto solo en colores lisos. Si quieres la pintura de Rossi o de tu equipo favorito en tu Pista GP R, estas son las opciones.",
            "content": f"""<p>Quien tiene un Pista GP R suele cuidar cada detalle del casco. Por eso sorprende que, al romperse el alerón, la única opción oficial sea un repuesto liso: AGV lo vende transparente, ahumado o negro, pero no con las decoraciones de sus réplicas.</p>
<h2>Por qué cambiar el alerón por uno decorado</h2>
<ul><li>Recuperas el aspecto de réplica si tu alerón original se rompió.</li><li>Le das un cambio de estilo al casco sin comprar otro.</li><li>Combinas el casco con tu moto o tu equipo favorito.</li></ul>
<h2>Las decoraciones disponibles</h2>
<ul>{lista}</ul>
<p>Todos tienen el mismo precio y se montan con los tornillos del alerón, igual que el original. Si es tu primera vez, sigue nuestra guía para cambiar el alerón paso a paso.</p>
<h2>Antes de comprar</h2>
<p>Estos alerones están hechos para el Pista GP R. Si tu casco es un GP RR o un Corsa R, revisa el nombre de cada repuesto o escríbenos antes de comprar. Puedes ver todos los alerones y el resto de piezas en la página de {a(P, "repuestos para AGV Pista GP R")}.</p>
<p><em>Alerones compatibles de diseño réplica, no fabricados por AGV. FatherMotoSport no es distribuidor oficial de AGV; los nombres de marcas, pilotos y equipos se usan solo para describir la decoración.</em></p>""",
        }
    if loc == "en":
        return {
            "title": "Livery Spoilers for the AGV Pista GP R: Soleluna, Winter Test and More",
            "excerpt": "AGV only sells the replacement spoiler in plain colors. If you want Rossi's paint or your favorite team on your Pista GP R, these are your options.",
            "content": f"""<p>Pista GP R owners tend to care about every detail of their helmet. That's why it's surprising that when the spoiler breaks, the only official option is a plain one: AGV sells it in clear, smoked or black, but not in the liveries of its replica helmets.</p>
<h2>Why switch to a livery spoiler</h2>
<ul><li>Get the replica look back if your original spoiler broke.</li><li>Give your helmet a fresh style without buying a new one.</li><li>Match the helmet to your bike or favorite team.</li></ul>
<h2>Available liveries</h2>
<ul>{lista}</ul>
<p>They're all the same price and mount with the spoiler screws, just like the original. If it's your first time, follow our step-by-step guide to replacing the spoiler.</p>
<h2>Before you buy</h2>
<p>These spoilers are made for the Pista GP R. If you have a GP RR or Corsa R, check each part name or message us before you order. You can see every spoiler and the rest of the parts on our {a(P, "AGV Pista GP R parts")} page.</p>
<p><em>Compatible replica-design spoilers, not made by AGV. FatherMotoSport is not an authorized AGV dealer; brand, rider and team names are used only to describe the livery.</em></p>""",
        }
    return {
        "title": "Aerofólios decorados para AGV Pista GP R: Soleluna, Winter Test e mais",
        "excerpt": "A AGV vende o aerofólio de reposição só em cores lisas. Se você quer a pintura do Rossi ou da sua equipe favorita no Pista GP R, estas são as opções.",
        "content": f"""<p>Quem tem um Pista GP R costuma cuidar de cada detalhe do capacete. Por isso surpreende que, quando o aerofólio quebra, a única opção oficial seja uma peça lisa: a AGV vende transparente, fumê ou preto, mas não com as pinturas das suas réplicas.</p>
<h2>Por que trocar por um aerofólio decorado</h2>
<ul><li>Você recupera o visual de réplica se o aerofólio original quebrou.</li><li>Muda o estilo do capacete sem comprar outro.</li><li>Combina o capacete com a sua moto ou equipe favorita.</li></ul>
<h2>Pinturas disponíveis</h2>
<ul>{lista}</ul>
<p>Todos têm o mesmo preço e são fixados com os parafusos do aerofólio, como o original. Se é a primeira vez, siga nosso guia para trocar o aerofólio passo a passo.</p>
<h2>Antes de comprar</h2>
<p>Estes aerofólios são feitos para o Pista GP R. Se o seu capacete é um GP RR ou Corsa R, confira o nome de cada peça ou fale com a gente antes de comprar. Veja todos os aerofólios e as demais peças na página de {a(P, "peças para AGV Pista GP R")}.</p>
<p><em>Aerofólios compatíveis de design réplica, não fabricados pela AGV. A FatherMotoSport não é revendedora oficial AGV; nomes de marcas, pilotos e equipes são usados só para descrever a pintura.</em></p>""",
    }


GUIAS = [
    ("como-cambiar-el-aleron-del-agv-pista-gp-r", guia_aleron, IMG + "6ad2a63d5d482_WhatsApp Image 2026-10-16 at 16.11.35.jpg"),
    ("agv-pista-gp-r-gp-rr-o-corsa-r-que-repuestos-le-quedan", guia_compat, IMG + "6b062094e3285_visor-agv-pista-gp-r-01.jpg"),
    ("alerones-decorados-para-agv-pista-gp-r", guia_liveries, IMG + "6ad2a85626aaf_HNG.jpg"),
]

out = []
for slug, fn, cover in GUIAS:
    es, en, pt = fn("es"), fn("en"), fn("pt")
    out.append({"slug": slug, "cover_image": cover.replace(" ", "%20"), **es, "translations": {"en": en, "pt": pt}})

dest = Path(__file__).with_name("guias-pista-gp-r-2026-12-07.json")
dest.write_text(json.dumps(out, ensure_ascii=False, indent=1))
print(f"{len(out)} guías -> {dest}")
for g in out:
    print(" ", g["slug"], "|", len(g["title"]), len(g["translations"]["en"]["title"]), "|", len(g["excerpt"]))
