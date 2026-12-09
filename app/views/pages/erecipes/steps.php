<?php

$recipeFlow = $recipeFlow ?? [];
$pageTitle = !empty($recipeFlow['isEditMode']) ? "Uredi recept - Postopek" : "Dodaj nov recept - Postopek";
include_once __DIR__ . "/../../components/head.php";
include_once __DIR__ . "/../../components/allergens.php";

$steps = array_values($steps ?? []);
if (empty($steps)) {
    $steps = [""];
}

$ingredients = $ingredients ?? [];
$selectedAllergens = $selected_allergens ?? [];
$allAllergens = $allergensData ?? [];
$allergensTouched = !empty($allergens_touched);
$selectedAllergenIds = array_map(
    static fn($allergen) => is_array($allergen) ? (int)($allergen['id'] ?? 0) : (int)$allergen,
    $selectedAllergens
);
$selectedAllergenIds = array_values(array_filter($selectedAllergenIds));
$estimatedWeightKg = 0.0;

foreach ($ingredients as $ingredient) {
    $quantity = (float)($ingredient['quantity'] ?? 0);
    $unit = $ingredient['unit'] ?? 'g';

    if (in_array($unit, ['g', 'ml'], true)) {
        $estimatedWeightKg += $quantity / 1000;
    } elseif (in_array($unit, ['kg', 'l'], true)) {
        $estimatedWeightKg += $quantity;
    }
}
?>

<link rel="stylesheet" href="<?= CSS_URL ?>allergens.css">

<body class="page-dodaj-recept">
    <?php require_once __DIR__ . "/../../components/sidebar.php"; ?>
    <?php require_once __DIR__ . "/../../components/top-tabs.php"; ?>

    <main class="main-content">
        <?php renderTopTabs('recipes', 'owned'); ?>

        <div class="card add-recipe-card">
            <div class="card-header">
                <div class="card-title"><?= htmlspecialchars($recipeFlow['cardTitle'] ?? 'Dodaj nov recept') ?></div>
                <i class="fa-solid fa-ellipsis dot-menu" aria-hidden="true"></i>
            </div>

            <form method="POST" class="add-recipe-form" autocomplete="off">
                <input type="hidden" name="_step" value="steps">

                <div class="card-body steps-card-body">
                    <div class="stepper">
                        <div class="step completed">
                            <div class="step-num"><i class="fa-solid fa-check" aria-hidden="true"></i></div>
                            <span>Sestavine</span>
                        </div>
                        <div class="step-line active"></div>

                        <div class="step active">
                            <div class="step-num">2</div>
                            <span>Postopek</span>
                        </div>
                        <div class="step-line"></div>

                        <div class="step">
                            <div class="step-num">3</div>
                            <span>Pregled</span>
                        </div>
                    </div>

                    <?php if (!empty($errorMessages)) : ?>
                        <div class="form-alert" role="alert">
                            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                            <div>
                                <?php foreach ($errorMessages as $msg): ?>
                                    <div><?= htmlspecialchars($msg) ?></div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <hr class="divider">

                    <div class="form-row postopek-info-row">
                        <div class="form-group">
                            <label class="form-label" for="cas-priprave">Čas priprave</label>
                            <div class="input-group">
                                <input
                                    type="number"
                                    id="cas-priprave"
                                    name="preparation-time"
                                    value="<?= htmlspecialchars($preparation_time ?? 0) ?>"
                                    min="0">
                                <select class="custom-select" aria-label="Enota časa priprave">
                                    <option>min</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="cas-kuhanja">Čas kuhanja</label>
                            <div class="input-group">
                                <input
                                    type="number"
                                    id="cas-kuhanja"
                                    name="cooking-time"
                                    value="<?= htmlspecialchars($cooking_time ?? 0) ?>"
                                    min="0">
                                <select class="custom-select" aria-label="Enota časa kuhanja">
                                    <option>min</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Končna teža pripravljene jedi</label>
                            <div class="input-with-icon">
                                <input
                                    type="text"
                                    class="form-control"
                                    value="<?= $estimatedWeightKg > 0 ? htmlspecialchars(number_format($estimatedWeightKg, 2, ',', '.') . ' Kg') : '' ?>"
                                    readonly>
                                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                            </div>
                        </div>

                        <div class="form-group">
                            <label class="form-label">Predlagani alergeni za recept</label>
                            <?php renderAllergens([
                                'mode' => 'display',
                                'containerId' => 'stepsAllergenIcons',
                                'allergens' => $allAllergens,
                                'selectedAllergenIds' => $selectedAllergenIds,
                                'enableSelection' => true,
                                'bare' => true,
                                'iconSize' => 36,
                            ]); ?>
                        </div>
                    </div>

                    <hr class="divider">

                    <div class="editor-wrapper">
                        <div class="editor-toolbar">
                            <div class="toolbar-group">
                                <button class="t-btn" type="button" id="btnUndo" title="Razveljavi"><i class="fa-solid fa-rotate-left" aria-hidden="true"></i></button>
                                <button class="t-btn" type="button" id="btnRedo" title="Uveljavi"><i class="fa-solid fa-rotate-right" aria-hidden="true"></i></button>
                            </div>
                            <div class="toolbar-group">
                                <button class="t-btn" type="button" id="btnCut" title="Izreži"><i class="fa-solid fa-scissors" aria-hidden="true"></i></button>
                                <button class="t-btn" type="button" id="btnCopy" title="Kopiraj"><i class="fa-regular fa-copy" aria-hidden="true"></i></button>
                                <button class="t-btn" type="button" id="btnPaste" title="Prilepi"><i class="fa-solid fa-paste" aria-hidden="true"></i></button>
                            </div>
                            <div class="toolbar-group">
                                <select class="t-select custom-select" id="selFontFamily" title="Pisava">
                                    <option value="IBM Plex Sans">IBM Plex Sans</option>
                                    <option value="Arial">Arial</option>
                                    <option value="Georgia">Georgia</option>
                                    <option value="Times New Roman">Times New Roman</option>
                                    <option value="Verdana">Verdana</option>
                                </select>
                            </div>
                            <div class="toolbar-group">
                                <select class="t-select custom-select" id="selFontSize" title="Velikost pisave">
                                    <option value="12">12</option>
                                    <option value="14" selected>14</option>
                                    <option value="16">16</option>
                                    <option value="18">18</option>
                                    <option value="24">24</option>
                                </select>
                            </div>
                            <div class="toolbar-group">
                                <button class="t-btn" type="button" id="btnBold" title="Krepko"><i class="fa-solid fa-bold" aria-hidden="true"></i></button>
                                <button class="t-btn" type="button" id="btnItalic" title="Ležeče"><i class="fa-solid fa-italic" aria-hidden="true"></i></button>
                                <button class="t-btn" type="button" id="btnUnderline" title="Podčrtano"><i class="fa-solid fa-underline" aria-hidden="true"></i></button>
                            </div>
                            <div class="toolbar-group">
                                <button class="t-btn" type="button" id="btnRemoveFormat" title="Odstrani oblikovanje"><i class="fa-solid fa-font" aria-hidden="true"></i></button>
                            </div>
                            <div class="toolbar-group">
                                <button class="t-btn" type="button" id="btnJustifyLeft" title="Poravnaj levo"><i class="fa-solid fa-align-left" aria-hidden="true"></i></button>
                                <button class="t-btn" type="button" id="btnUnorderedList" title="Seznam"><i class="fa-solid fa-list-ul" aria-hidden="true"></i></button>
                            </div>
                        </div>

                        <div class="recipe-steps-editor" id="stepsEditor">
                            <?php foreach ($steps as $index => $stepText): ?>
                                <div class="editor-row step-row">
                                    <div class="editor-row-left">
                                        <div class="e-dot"><?= $index + 1 ?></div>
                                        <div class="e-line"></div>
                                    </div>
                                    <div class="editor-row-right">
                                        <div class="editor-textarea step-textarea" contenteditable="true" data-placeholder="Vnesite korak <?= $index + 1 ?>..."><?= $stepText ?></div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <input type="hidden" name="steps" id="stepsInput">
                    <input type="hidden" name="selected_allergens" id="selectedAllergensInput" value="<?= htmlspecialchars(json_encode($selectedAllergenIds), ENT_QUOTES, 'UTF-8') ?>">

                    <div class="add-btn-wrapper">
                        <div class="footer-center">
                            <button class="btn-outline" id="btnDodajKorak" type="button">
                                <i class="fa-solid fa-plus" aria-hidden="true"></i>
                                Dodaj korak
                            </button>
                            <button class="btn-outline" id="btnOdstraniKorak" type="button">
                                <i class="fa-solid fa-minus" aria-hidden="true"></i>
                                Odstrani korak
                            </button>
                        </div>
                    </div>
                </div>

                <div class="card-footer">
                    <div class="footer-center">
                        <a href="<?= BASE_URL ?>e-recipes/add" class="btn-ghost">
                            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
                            Nazaj
                        </a>
                        <button type="submit" class="btn-primary">
                            Naprej
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    </div>
                    <div class="footer-right">
                        <button class="btn-outline" id="btnDeleteAll" type="button">
                            <i class="fa-regular fa-trash-can" aria-hidden="true"></i>
                            <?= htmlspecialchars($recipeFlow['secondaryActionLabel'] ?? 'Izbriši') ?>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </main>

    <script>
        const DRAFT_SAVE_URL = <?= json_encode(BASE_URL . "e-recipes/save-draft") ?>;
        const DRAFT_DISCARD_URL = <?= json_encode(BASE_URL . "e-recipes/discard-draft") ?>;
        const RECIPES_URL = <?= json_encode(BASE_URL . "e-recipes") ?>;
        const IS_EDIT_MODE = <?= !empty($recipeFlow['isEditMode']) ? 'true' : 'false' ?>;
        let currentEditor = null;
        let stepsDraftTimer = null;
        let allergensTouched = <?= $allergensTouched ? 'true' : 'false' ?>;

        function getEditors() {
            return Array.from(document.querySelectorAll('.step-textarea'));
        }

        function updateStepNumbers() {
            document.querySelectorAll('.step-row').forEach((row, index) => {
                row.querySelector('.e-dot').textContent = index + 1;
                row.querySelector('.step-textarea').dataset.placeholder = `Vnesite korak ${index + 1}...`;
            });
        }

        function createStepRow(stepText = '') {
            const row = document.createElement('div');
            row.className = 'editor-row step-row';
            row.innerHTML = `
                <div class="editor-row-left">
                    <div class="e-dot"></div>
                    <div class="e-line"></div>
                </div>
                <div class="editor-row-right">
                    <div class="editor-textarea step-textarea" contenteditable="true" data-placeholder=""></div>
                </div>
            `;
            row.querySelector('.step-textarea').innerHTML = stepText;
            bindEditor(row.querySelector('.step-textarea'));
            return row;
        }

        function bindEditor(editor) {
            editor.addEventListener('focus', () => {
                currentEditor = editor;
            });
            editor.addEventListener('input', scheduleStepsDraftSave);
            editor.addEventListener('paste', event => {
                event.preventDefault();
                const text = (event.clipboardData || window.clipboardData).getData('text/plain');
                document.execCommand('insertText', false, text);
            });
        }

        function addStep() {
            const editor = document.getElementById('stepsEditor');
            const row = createStepRow();
            editor.appendChild(row);
            updateStepNumbers();
            row.querySelector('.step-textarea').focus();
            scheduleStepsDraftSave();
        }

        function removeLastStep() {
            const rows = document.querySelectorAll('.step-row');
            if (rows.length <= 1) {
                rows[0]?.querySelector('.step-textarea')?.replaceChildren();
                scheduleStepsDraftSave();
                return;
            }

            rows[rows.length - 1].remove();
            updateStepNumbers();
            scheduleStepsDraftSave();
        }

        function deleteAllSteps() {
            if (IS_EDIT_MODE) {
                fetch(DRAFT_DISCARD_URL, { method: "POST" })
                    .finally(() => {
                        window.location.href = RECIPES_URL;
                    });
                return;
            }

            const editor = document.getElementById('stepsEditor');
            editor.replaceChildren(createStepRow());
            updateStepNumbers();
            scheduleStepsDraftSave();
        }

        function focusCurrentEditor() {
            if (!currentEditor) {
                currentEditor = document.querySelector('.step-textarea');
            }
            currentEditor?.focus();
        }

        function runCommand(command, value = null) {
            focusCurrentEditor();
            document.execCommand(command, false, value);
            scheduleStepsDraftSave();
        }

        function collectSteps() {
            return getEditors().map(editor => editor.innerHTML.trim());
        }

        function collectSelectedAllergenIds() {
            return Array.from(document.querySelectorAll('#stepsAllergenIcons .allergen-icon-wrapper.is-selected[data-allergen-id]'))
                .map(item => Number(item.dataset.allergenId))
                .filter(Boolean);
        }

        function toggleStepAllergen(item) {
            const isSelected = !item.classList.contains('is-selected');

            item.classList.toggle('is-selected', isSelected);
            item.classList.toggle('is-muted', !isSelected);
            item.dataset.selected = isSelected ? 'true' : 'false';
            item.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            allergensTouched = true;
            document.getElementById("selectedAllergensInput").value = JSON.stringify(collectSelectedAllergenIds());
            scheduleStepsDraftSave();
        }

        function collectStepsDraft() {
            return {
                _step: "steps",
                preparation_time: document.querySelector("#cas-priprave")?.value ?? 0,
                cooking_time: document.querySelector("#cas-kuhanja")?.value ?? 0,
                allergens_touched: allergensTouched,
                selected_allergens: collectSelectedAllergenIds(),
                steps: collectSteps()
            };
        }

        function scheduleStepsDraftSave() {
            clearTimeout(stepsDraftTimer);

            stepsDraftTimer = setTimeout(() => {
                fetch(DRAFT_SAVE_URL, {
                    method: "POST",
                    headers: { "Content-Type": "application/json" },
                    body: JSON.stringify(collectStepsDraft())
                }).catch(() => {});
            }, 800);
        }

        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('.step-textarea').forEach(bindEditor);
            currentEditor = document.querySelector('.step-textarea');
            updateStepNumbers();

            document.getElementById('btnDodajKorak')?.addEventListener('click', addStep);
            document.getElementById('btnOdstraniKorak')?.addEventListener('click', removeLastStep);
            document.getElementById('btnDeleteAll')?.addEventListener('click', deleteAllSteps);

            document.querySelectorAll('#stepsAllergenIcons .selectable-allergen').forEach(item => {
                item.addEventListener('click', () => toggleStepAllergen(item));
                item.addEventListener('keydown', event => {
                    if (event.key === 'Enter' || event.key === ' ') {
                        event.preventDefault();
                        toggleStepAllergen(item);
                    }
                });
            });

            document.getElementById('btnUndo')?.addEventListener('click', () => runCommand('undo'));
            document.getElementById('btnRedo')?.addEventListener('click', () => runCommand('redo'));
            document.getElementById('btnCut')?.addEventListener('click', () => runCommand('cut'));
            document.getElementById('btnCopy')?.addEventListener('click', () => runCommand('copy'));
            document.getElementById('btnPaste')?.addEventListener('click', () => runCommand('paste'));
            document.getElementById('btnBold')?.addEventListener('click', () => runCommand('bold'));
            document.getElementById('btnItalic')?.addEventListener('click', () => runCommand('italic'));
            document.getElementById('btnUnderline')?.addEventListener('click', () => runCommand('underline'));
            document.getElementById('btnRemoveFormat')?.addEventListener('click', () => runCommand('removeFormat'));
            document.getElementById('btnJustifyLeft')?.addEventListener('click', () => runCommand('justifyLeft'));
            document.getElementById('btnUnorderedList')?.addEventListener('click', () => runCommand('insertUnorderedList'));

            document.getElementById('selFontFamily')?.addEventListener('change', event => {
                runCommand('fontName', event.target.value);
            });
            document.getElementById('selFontSize')?.addEventListener('change', event => {
                runCommand('fontSize', '3');
                const selection = window.getSelection();
                const anchor = selection?.anchorNode?.parentElement;
                if (anchor?.tagName === 'FONT') {
                    anchor.removeAttribute('size');
                    anchor.style.fontSize = `${event.target.value}px`;
                }
            });

            document.querySelectorAll("#cas-priprave, #cas-kuhanja").forEach(el => {
                el.addEventListener("input", scheduleStepsDraftSave);
                el.addEventListener("focus", function() {
                    if (this.value === '0') this.value = '';
                });
            });

            document.querySelector("form")?.addEventListener("submit", function() {
                document.getElementById("stepsInput").value = JSON.stringify(collectSteps());
                document.getElementById("selectedAllergensInput").value = JSON.stringify(collectSelectedAllergenIds());
            });
        });
    </script>
</body>

</html>
