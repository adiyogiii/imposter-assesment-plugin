(function(){
    'use strict';
    // Use plain DOM + small helper to avoid quoting pitfalls and jQuery string selectors that may be malformed.

    // Helper: select
    function $(sel, ctx) { return (ctx || document).querySelector(sel); }
    function $all(sel, ctx) { return Array.prototype.slice.call((ctx || document).querySelectorAll(sel)); }

    // Wait for jsPDF and html2canvas to be loaded (enqueued via WordPress)
    function waitForLibraries(cb) {
        var checkInterval = setInterval(function() {
            if (window.jspdf && window.jspdf.jsPDF && window.html2canvas) {
                clearInterval(checkInterval);
                cb();
            }
        }, 100);
        // Timeout after 10 seconds
        setTimeout(function() {
            if (checkInterval) clearInterval(checkInterval);
        }, 10000);
    }

    // Compute min/max
    function computeMin() { return $all('.ia-question').length * 1; }
    function computeMax() { return $all('.ia-question').length * 5; }

    // Get category data from backend (window.ia_category_data is set by PHP)
    // Falls back to empty object if not available
    var categoryData = window.ia_category_data || {};

    // Helper to get category range
    function getCategoryRange(categoryName) {
        var data = categoryData[categoryName];
        if (data && data.min !== undefined && data.max !== undefined) {
            return { min: data.min, max: data.max };
        }
        return null;
    }

    // Helper to get category severity thresholds
    function getCategorySeverity(score, categoryName) {
        var data = categoryData[categoryName];
        if (!data || !data.thresholds || !Array.isArray(data.thresholds)) {
            return { label: 'N/A', class: 'moderate' };
        }
        var thresholds = data.thresholds;
        for (var i = 0; i < thresholds.length; i++) {
            if (score <= thresholds[i].max) {
                return thresholds[i];
            }
        }
        // Return the last threshold if score exceeds all
        return thresholds[thresholds.length - 1];
    }

    // Calculate answers; returns null if unanswered
    function calculateAssessment() {
        var total = 0;
        var perCategory = {}; // {catId: sum}
        var answers = [];     // [{ qid, value, question }]
        var questions = $all('.ia-question');
        for (var i = 0; i < questions.length; i++) {
            var q = questions[i];
            var postId = q.getAttribute('data-qid') || '';
            // safe name: input[name="q_<id>"]
            var name = 'q_' + postId;
            // find checked radio within this question block
            var selector = 'input[type="radio"][name="' + name + '"]';
            var radios = q.querySelectorAll(selector);
            var found = false;
            for (var r = 0; r < radios.length; r++) {
                if (radios[r].checked) {
                    found = true;
                    var val = parseInt(radios[r].value, 10) || 0;
                    total += val;

                    // capture question text for backend review (e.g. "1. Question text")
                    var titleEl = q.querySelector('h4');
                    var questionText = titleEl ? titleEl.textContent.trim() : '';
                    answers.push({
                        qid: postId,
                        value: val,
                        question: questionText
                    });

                    // categories
                    var catsAttr = q.getAttribute('data-cats') || '';
                    if (catsAttr.trim() !== '') {
                        var catIds = catsAttr.split(',');
                        for (var ci = 0; ci < catIds.length; ci++) {
                            var cid = catIds[ci].trim();
                            if (!cid) continue;
                            if (!perCategory[cid]) perCategory[cid] = 0;
                            perCategory[cid] += val;
                        }
                    }
                    break;
                }
            }
            if (!found) {
                return null; // unanswered
            }
        }
        return { total: total, perCategory: perCategory, answers: answers };
    }

    // Build results DOM using safe programmatic creation
    // function buildResultsFragment(data) {
    //     var frag = document.createDocumentFragment();

    //     var h3 = document.createElement('h3');
    //     h3.style.marginTop = '0';
    //     h3.textContent = 'Total score: ' + data.total + ' (' + computeMin() + ' - ' + computeMax() + ')';
    //     frag.appendChild(h3);

    //     var band = '';
    //     if (data.total <= 50) band = 'Low impostor feelings';
    //     else if (data.total <= 75) band = 'Moderate impostor feelings';
    //     else if (data.total <= 100) band = 'High impostor feelings';
    //     else band = 'Severe impostor feelings';

    //     var bandBox = document.createElement('div');
    //     bandBox.style.padding = '8px';
    //     bandBox.style.margin = '8px 0';
    //     bandBox.style.borderRadius = '6px';
    //     bandBox.style.background = '#f3f4f6';
    //     var bstrong = document.createElement('strong');
    //     bstrong.textContent = band;
    //     bandBox.appendChild(bstrong);
    //     frag.appendChild(bandBox);

    //     var dimsWrap = document.createElement('div');
    //     dimsWrap.style.marginTop = '12px';
    //     var dimsTitle = document.createElement('h4');
    //     dimsTitle.textContent = 'Dimension scores';
    //     dimsWrap.appendChild(dimsTitle);

    //     var grid = document.createElement('div');
    //     grid.style.display = 'flex';
    //     grid.style.flexWrap = 'wrap';
    //     grid.style.gap = '12px';
    //     grid.style.marginTop = '8px';

    //     var any = false;
    //     for (var cid in data.perCategory) {
    //         if (!Object.prototype.hasOwnProperty.call(data.perCategory, cid)) continue;
    //         any = true;
    //         var card = document.createElement('div');
    //         card.style.padding = '10px';
    //         card.style.borderRadius = '6px';
    //         card.style.background = '#fff';
    //         card.style.border = '1px solid #e6e6e6';
    //         card.style.width = '220px';

    //         var label = (window.ia_term_map && window.ia_term_map[cid]) ? window.ia_term_map[cid] : ('Category ' + cid);
    //         var titleEl = document.createElement('strong');
    //         titleEl.textContent = label;
    //         card.appendChild(titleEl);

    //         var scoreDiv = document.createElement('div');
    //         scoreDiv.textContent = 'Score: ' + data.perCategory[cid];
    //         card.appendChild(scoreDiv);

    //         grid.appendChild(card);
    //     }

    //     if (!any) {
    //         var none = document.createElement('div');
    //         none.style.padding = '8px';
    //         none.style.color = '#555';
    //         none.textContent = 'No category scoring available.';
    //         grid.appendChild(none);
    //     }

    //     dimsWrap.appendChild(grid);
    //     frag.appendChild(dimsWrap);

    //     var foot = document.createElement('div');
    //     foot.style.marginTop = '12px';
    //     foot.style.fontSize = '0.9rem';
    //     foot.style.color = '#555';
    //     foot.textContent = 'This is a self-assessment and not a clinical diagnosis. If you find results distressing, consider speaking with a qualified professional.';
    //     frag.appendChild(foot);

    //     return frag;
    // }
    function buildStyledResults(data) {
    var frag = document.createDocumentFragment();

    // Heading
    var heading = document.createElement('h2');
    heading.textContent = 'Your Overall Impostor Syndrome Score';
    heading.style.marginTop = '0';
    heading.style.marginBottom = '0.5rem';
    frag.appendChild(heading);

    // Total score line
    var scoreLine = document.createElement('div');
    scoreLine.className = 'ia-result-score';
    scoreLine.innerHTML = 'Total score: <strong>' + data.total + '</strong> (range: ' + computeMin() + '-' + computeMax() + ')';
    frag.appendChild(scoreLine);

    // Band classification
    var band = '';
    if (data.total <= 50) band = 'low';
    else if (data.total <= 75) band = 'moderate';
    else if (data.total <= 100) band = 'high';
    else band = 'severe';

    var badge = document.createElement('span');
    badge.className = 'ia-badge ia-badge-' + band;

    if (band === 'low') badge.textContent = 'Low impostor feelings';
    if (band === 'moderate') badge.textContent = 'Moderate impostor feelings';
    if (band === 'high') badge.textContent = 'High impostor feelings';
    if (band === 'severe') badge.textContent = 'Severe impostor feelings';

    frag.appendChild(badge);

    // Subtitle
    var desc = document.createElement('p');
    desc.textContent = "This score reflects how frequently and intensely you experience impostor syndrome thoughts and feelings in professional settings.";
    desc.style.marginTop = "10px";
    desc.style.marginBottom = "0";
    frag.appendChild(desc);

    // Dimension heading
    var dimHeading = document.createElement('h2');
    dimHeading.textContent = 'Your Impostor Profile by Dimension';
    dimHeading.style.marginTop = '1.5rem';
    dimHeading.style.marginBottom = '0.5rem';
    frag.appendChild(dimHeading);

    // Explanation
    var dimExplain = document.createElement('p');
    dimExplain.style.color = "#4b5563";
    dimExplain.style.fontSize = "0.9rem";
    dimExplain.style.marginBottom = "1rem";
    dimExplain.innerHTML = "These sub-scores highlight <strong>where impostor patterns show up most strongly</strong> for you - for example, fear of failure, attributing success to luck, or perfectionistic overworking.";
    frag.appendChild(dimExplain);

    var dimGrid = document.createElement('div');
    dimGrid.className = 'ia-dim-grid';

    // Create cards - need to sort by category name for consistency
    var categoryEntries = [];
    for (var cid in data.perCategory) {
        if (!data.perCategory.hasOwnProperty(cid)) continue;
        var catName = window.ia_term_map[cid] || ('Category ' + cid);
        categoryEntries.push({
            id: cid,
            name: catName,
            score: data.perCategory[cid]
        });
    }
    
    // Sort by category name
    categoryEntries.sort(function(a, b) {
        return a.name.localeCompare(b.name);
    });

    for (var i = 0; i < categoryEntries.length; i++) {
        var entry = categoryEntries[i];
        var catName = entry.name;
        var score = entry.score;
        var range = getCategoryRange(catName);
        var rangeText = range ? 'Range ' + range.min + '-' + range.max : '';
        var severity = getCategorySeverity(score, catName);

        var card = document.createElement('div');
        card.className = 'ia-dim-card';

        var title = document.createElement('h3');
        title.textContent = catName;
        card.appendChild(title);

        // Score with range
        var scoreDiv = document.createElement('div');
        scoreDiv.className = 'ia-result-score';
        scoreDiv.innerHTML = 'Score: <strong>' + score + '</strong> (' + rangeText + ')';
        card.appendChild(scoreDiv);

        // Badge
        var cardBadge = document.createElement('span');
        cardBadge.className = 'ia-badge ia-badge-' + severity.class;
        cardBadge.textContent = severity.label;
        card.appendChild(cardBadge);

        dimGrid.appendChild(card);
    }

    frag.appendChild(dimGrid);

    // Important footnote
    var footnote = document.createElement('div');
    footnote.className = 'ia-footnote';
    footnote.innerHTML = '<strong>Important:</strong> This self-assessment is <em>not</em> a diagnosis. It\'s a reflective tool to help you notice patterns in how you relate to your own success, confidence, and performance. If your scores are in the high or severe ranges and these feelings are distressing or impacting your well-being, consider speaking with a qualified mental health professional or coach for support.';
    frag.appendChild(footnote);

    return frag;
}


    // Render results into #ia-results
    // function renderResults(data) {
    //     var container = document.getElementById('ia-results');
    //     if (!container) return;
    //     // clear
    //     container.innerHTML = '';
    //     var frag = buildResultsFragment(data);
    //     container.appendChild(frag);
    //     container.style.display = '';
    //     if (container.scrollIntoView) container.scrollIntoView({behavior:'smooth'});
    // }
    // Save submission via AJAX (optional email + results HTML)
    function submitResults(data) {
        try {
            if (!window.iaAjax || !iaAjax.ajax_url || !iaAjax.nonce) return;

            var resultsContainer = document.getElementById('ia-results');
            if (!resultsContainer) return;

            var emailInput = document.getElementById('ia-email');
            var email = emailInput ? (emailInput.value || '').trim() : '';

            // Snapshot of the rendered results HTML
            var resultsHtml = resultsContainer.innerHTML || '';

            // Build per-category scores mapped to category names for backend
            var perCategoryNamed = {};
            if (window.ia_term_map && data.perCategory) {
                for (var cid in data.perCategory) {
                    if (!Object.prototype.hasOwnProperty.call(data.perCategory, cid)) continue;
                    var name = ia_term_map[cid] || ('Category ' + cid);
                    perCategoryNamed[name] = data.perCategory[cid];
                }
            }

            var formData = new FormData();
            formData.append('action', 'ia_submit');
            formData.append('nonce', iaAjax.nonce);
            formData.append('email', email);
            formData.append('results_html', resultsHtml);
            formData.append('total_score', String(data.total));
            formData.append('per_category_named', JSON.stringify(perCategoryNamed));
            if (data.answers && Array.isArray(data.answers)) {
                formData.append('answers_raw', JSON.stringify(data.answers));
            }

            fetch(iaAjax.ajax_url, {
                method: 'POST',
                body: formData
            }).then(function(resp) {
                return resp.json();
            }).then(function(json) {
                // Optional: basic console logging; UI stays clean
                if (!json || !json.success) {
                    console.warn('IA submission not saved', json);
                }
            }).catch(function(err) {
                console.error('IA submission error', err);
            });
        } catch (err) {
            console.error('IA submitResults failed', err);
        }
    }

    function renderResults(data) {
        var container = document.getElementById('ia-results');
        container.innerHTML = '';
        container.appendChild(buildStyledResults(data));
        container.style.display = 'block';
        container.scrollIntoView({behavior:'smooth'});

        // After rendering, attempt to persist submission via AJAX
        submitResults(data);
    }


    // Event handlers
    function onCalculateClick(e) {
        e.preventDefault();
        var res = calculateAssessment();
        if (!res) {
            alert('Please answer all questions before calculating your results.');
            return;
        }
        renderResults(res);
    }

    function onPdfClick(e) {
        e.preventDefault();
        var res = calculateAssessment();
        if (!res) {
            alert('Please answer all questions before downloading PDF.');
            return;
        }

        // Create a styled wrapper for PDF
        var wrapper = document.createElement('div');
        wrapper.style.padding = '20px';
        wrapper.style.fontFamily = 'system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif';
        wrapper.style.color = '#111827';
        wrapper.style.maxWidth = '800px';
        wrapper.style.margin = '0 auto';
        wrapper.style.background = '#ffffff';

        var frag = buildStyledResults(res);
        wrapper.appendChild(frag);

        // Get CSS styles from the page
        var styleSheet = '';
        var sheets = document.styleSheets;
        for (var s = 0; s < sheets.length; s++) {
            try {
                var rules = sheets[s].cssRules || sheets[s].rules;
                if (rules) {
                    for (var r = 0; r < rules.length; r++) {
                        var rule = rules[r];
                        if (rule.selectorText && (
                            rule.selectorText.indexOf('ia-') !== -1 ||
                            rule.selectorText.indexOf('.result-') !== -1 ||
                            rule.selectorText.indexOf('.badge-') !== -1
                        )) {
                            styleSheet += rule.cssText + '\n';
                        }
                    }
                }
            } catch (e) {
                // Cross-origin stylesheets may throw errors
            }
        }

        // Add inline styles for PDF
        var styleEl = document.createElement('style');
        styleEl.textContent = styleSheet + `
            .ia-result-score { font-size: 0.85rem; color: #6b7280; margin-bottom: 0.25rem; }
            .ia-badge { display: inline-block; padding: 0.25rem 0.75rem; border-radius: 999px; font-size: 0.8rem; font-weight: 600; color: #ffffff; margin-bottom: 0.75rem; }
            .ia-badge-low { background: #16a34a; }
            .ia-badge-moderate { background: #f59e0b; }
            .ia-badge-high { background: #ef4444; }
            .ia-badge-severe { background: #b91c1c; }
            .ia-dim-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; margin-top: 1rem; }
            .ia-dim-card { padding: 0.9rem 1rem; border-radius: 0.75rem; background: #ffffff; border: 1px solid #e5e7eb; font-size: 0.9rem; }
            .ia-dim-card h3 { margin: 0 0 0.25rem; font-size: 0.95rem; }
            .ia-footnote { margin-top: 1rem; font-size: 0.8rem; color: #6b7280; }
            h2 { font-size: 1.4rem; font-weight: 700; }
        `;
        wrapper.insertBefore(styleEl, wrapper.firstChild);

        // Temporarily add to DOM for rendering
        wrapper.style.position = 'absolute';
        wrapper.style.left = '-9999px';
        wrapper.style.top = '0';
        document.body.appendChild(wrapper);

        // Wait for both jsPDF and html2canvas (enqueued via WordPress)
        waitForLibraries(function(){
            try {
                    // Use html2canvas to capture the content
                    window.html2canvas(wrapper, {
                        scale: 2,
                        useCORS: true,
                        logging: false,
                        backgroundColor: '#ffffff'
                    }).then(function(canvas) {
                        var imgData = canvas.toDataURL('image/png');
                        var pdf = new window.jspdf.jsPDF('p', 'mm', 'a4');
                        var imgWidth = 210; // A4 width in mm
                        var pageHeight = 297; // A4 height in mm
                        var imgHeight = (canvas.height * imgWidth) / canvas.width;
                        var heightLeft = imgHeight;
                        var position = 0;

                        pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                        heightLeft -= pageHeight;

                        while (heightLeft > 0) {
                            position = heightLeft - imgHeight;
                            pdf.addPage();
                            pdf.addImage(imgData, 'PNG', 0, position, imgWidth, imgHeight);
                            heightLeft -= pageHeight;
                        }

                        document.body.removeChild(wrapper);
                        pdf.save('impostor-assessment.pdf');
                    }).catch(function(err) {
                        document.body.removeChild(wrapper);
                        console.error(err);
                        alert('PDF generation failed. See console for details.');
                    });
                } catch (err) {
                    if (wrapper.parentNode) document.body.removeChild(wrapper);
                    console.error(err);
                    alert('PDF generation failed. See console for details.');
                }
            });
    }

    
    // Init: attach handlers after DOM ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initHandlers);
    } else {
        initHandlers();
    }

    function initHandlers() {
        var calcBtn = document.getElementById('ia-calc');
        if (calcBtn) calcBtn.addEventListener('click', onCalculateClick);

        var pdfBtn = document.getElementById('ia-pdf');
        if (pdfBtn) pdfBtn.addEventListener('click', onPdfClick);
    }

})();
