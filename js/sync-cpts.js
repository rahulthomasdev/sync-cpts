document.addEventListener('DOMContentLoaded', function () {
    const wrapper = document.getElementById('cpt-relations-wrapper');
    const addRelationBtn = document.getElementById('add-relation');
    const template = document.getElementById('relation-template');
    let relationIndex = document.querySelectorAll('.cpt-relation').length;

    // Add CPT relation block
    addRelationBtn?.addEventListener('click', function () {
        const html = template.innerHTML.replace(/__INDEX__/g, relationIndex);
        wrapper.insertAdjacentHTML('beforeend', html);
        attachEvents();
        relationIndex++;
    });

    function attachEvents() {
        // Remove relation
        document.querySelectorAll('.remove-relation').forEach(btn => {
            btn.removeEventListener('click', handleRemoveRelation);
            btn.addEventListener('click', handleRemoveRelation);
        });

        // Add meta mapping
        document.querySelectorAll('.add-meta').forEach(btn => {
            btn.removeEventListener('click', handleAddMeta);
            btn.addEventListener('click', handleAddMeta);
        });

        // Remove meta mapping
        document.querySelectorAll('.remove-meta').forEach(btn => {
            btn.removeEventListener('click', handleRemoveMeta);
            btn.addEventListener('click', handleRemoveMeta);
        });

        // Attach auoto load to relations
        document.querySelectorAll('.cpt-relation').forEach(relation => {
            attach_auto_load_to_relations(relation);
        })
    }

    function handleRemoveRelation(e) {
        e.preventDefault();
        if (confirm('Remove this CPT relation?')) {
            e.target.closest('.cpt-relation').remove();
        }
    }

    function handleAddMeta(e) {
        e.preventDefault();
        const tbody = e.target.closest('tbody');
        const relation = e.target.closest('.cpt-relation');
        const index = relation.dataset.index;
        const currentRows = tbody.querySelectorAll('tr').length - 1;
        const row = `
            <tr>
                <td>
                    <select name="sync-ctps[cpt_relations][${index}][meta_maps][${currentRows}][source]" class="cpt_to_sync_from_dynamic">
                        <option value="">Select Field</option>
                    </select>
                </td>
                <td>
                    <select name="sync-ctps[cpt_relations][${index}][meta_maps][${currentRows}][target]" class="cpt_to_sync_to_dynamic">
                        <option value="">Select Field</option>
                    </select>
                </td>
                <td>
                    <textarea name="sync-ctps[cpt_relations][${index}][meta_maps][${currentRows}][filter]"></textarea>
                </td>
                <td><a href="#" class="remove-meta button">Remove</a></td>
            </tr>
        `;
        e.target.closest('tr').insertAdjacentHTML('beforebegin', row);
        attach_auto_load_to_relations(relation);
        loadOlderMetas(relation);
        attachEvents();
    }

    function handleRemoveMeta(e) {
        e.preventDefault();
        e.target.closest('tr').remove();
    }

    attachEvents();

    document.getElementById('sync-now')?.addEventListener('click', function () {
        fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ action: 'sync_now', 'nonce': sync_ctps.sync_now_nonce }).toString()
        }).then(response => response.json()).then(data => {
            if (data && data?.is_running) {
                callProgress();
            }
        });
    })

    callProgress();


    function callProgress() {
        fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ action: 'get_progress', 'nonce': sync_ctps.sync_now_nonce }).toString()
        }).then(response => response.json()).then(data => {
            let interval;
            if (data && data?.is_running) {
                document.getElementById('progress_indicator').style.opacity = '1';
                it = document.getElementById('progress_indicator');
                it.style.width = data.progress + '%';
                document.getElementById('progress_text').textContent = data.progress + '%';
                document.getElementById('sync-now').disabled = true;
                interval = setTimeout(callProgress, 1500);
            } else {
                document.getElementById('progress_indicator').style.width = '0%';
                document.getElementById('progress_text').textContent = '';
                document.getElementById('sync-now').disabled = false;
                clearInterval(interval);
                return false;
            }
        });
    }

    document.getElementById('sync-reset')?.addEventListener('click', function () {
        fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ action: 'sync_reset', 'nonce': sync_ctps.sync_now_nonce }).toString()
        }).then(response => response.json()).then(data => {
            console.log(data);
        });
    })
});


document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.cpt-relation').forEach(relation => {
        attach_auto_load_to_relations(relation);
    })
});

function attach_auto_load_to_relations(relation) {
    const url = relation.getElementsByClassName('sync_from_url')[0];
    let typingTimer = null;
    let doneTypingInterval = 1000;

    url.addEventListener('keyup', function () {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(doneTyping(relation), doneTypingInterval);
    });

    url.addEventListener('keydown', function () {
        clearTimeout(typingTimer);
    });

    const cpt_to_sync_from = relation.getElementsByClassName('from-cpt')[0];
    const cpt_to_sync_to = relation.getElementsByClassName('to-cpt')[0];

    if (cpt_to_sync_from && cpt_to_sync_to) {
        retrieveMetas(relation);

        cpt_to_sync_from.addEventListener('change', function () {
            if (this.value && cpt_to_sync_to.value != '') {
                retrieveMetas(relation);
            }
        })

        cpt_to_sync_to.addEventListener('change', function () {
            if (this.value && cpt_to_sync_from.value != '') {
                retrieveMetas(relation);
            }
        })
    }
}


function retrieveMetas(relation) {
    const sync_to_url = relation.getElementsByClassName('sync_from_url')[0];
    const sync_to_url_value = sync_to_url.value.trim();
    if (sync_to_url_value == '') return;
    const url = new URL(sync_to_url_value);
    if (url.protocol === "http:" || url.protocol === "https:") {
        const custom_post_types_url = url.href.replace(/\/+$/, '');
        const cpt_to_sync_from_value = relation.getElementsByClassName('from-cpt')[0].value;
        const cpt_to_sync_to_value = relation.getElementsByClassName('to-cpt')[0].value;


        cpt_to_sync_from_value && fetch(custom_post_types_url + "/wp-json/custom/v1/acf-field-groups/" + cpt_to_sync_from_value, {
            method: 'GET',
        }).then(response => response.json()).then(data => {
            const selects = relation.getElementsByClassName('cpt_to_sync_from_dynamic');

            for (const select of selects) {
                const dataSelectedAttr = select.getAttribute('data-selected');

                let options = '';
                options += '<option value="acf_defualt_value" selected>ACF Default Value</option>';
                for (const item of data) {
                    for (const field of item.fields) {
                        if (dataSelectedAttr === field.name) {
                            options += '<option value="' + field.name + '" selected>' + field.label + '</option>';
                        } else {
                            options += '<option value="' + field.name + '">' + field.label + '</option>';
                        }
                    }
                }
                select.innerHTML = options;
            }
        })

        cpt_to_sync_to_value && fetch(ajaxurl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded'
            },
            body: new URLSearchParams({ action: 'get_cpt_to_sync_to_metas', 'post_type': cpt_to_sync_to_value }).toString()
        }).then(response => response.json()).then(data => {
            const selects = relation.getElementsByClassName('cpt_to_sync_to_dynamic');

            for (const select of selects) {
                const dataSelectedAttr = select.getAttribute('data-selected');

                if (data.data) {
                    let options = '';
                    for (const item of data.data) {
                        for (const field of item.fields) {
                            if (dataSelectedAttr === field.name) {
                                options += '<option value="' + field.name + '" selected>' + field.label + '</option>';
                            } else {
                                options += '<option value="' + field.name + '">' + field.label + '</option>';
                            }
                        }
                    }
                    select.innerHTML = options;
                }
            }
        });
    }
}

function doneTyping(relation) {
    const sync_to_url = relation.getElementsByClassName('sync_from_url')[0];
    const sync_to_url_value = sync_to_url.value.trim();
    const url = new URL(sync_to_url_value);
    if (url.protocol === "http:" || url.protocol === "https:") {
        const custom_post_types_url = url.href.replace(/\/+$/, '') + "/wp-json/custom/v1/post-types";
        fetch(custom_post_types_url).then(response => response.json()).then(data => {
            console.log('CPT', data);
            if (data && data.length > 0) {
                const cpt_to_sync_from = relation.getElementsByClassName('from-cpt')[0];
                for (const cpt of data) {
                    const option = document.createElement('option');
                    option.value = cpt?.slug;
                    option.text = cpt?.name;
                    cpt_to_sync_from.appendChild(option);
                }
            }
        });
    } else {
        console.error("Invalid URL");
        return;
    }

}

function loadOlderMetas(relation) {

    const olderSourceMetaOptions = document.querySelector('select[name="sync-ctps[cpt_relations][0][meta_maps][0][source]"]').innerHTML;
    const olderTargetMetaOptions = document.querySelector('select[name="sync-ctps[cpt_relations][0][meta_maps][0][target]"]').innerHTML;

    if (olderSourceMetaOptions) {
        const sourceMetaSelect = relation.getElementsByClassName('cpt_to_sync_from_dynamic');
        sourceMetaSelect[sourceMetaSelect.length - 1].innerHTML = olderSourceMetaOptions;
    }

    if (olderTargetMetaOptions) {
        const targetMetaSelect = relation.getElementsByClassName('cpt_to_sync_to_dynamic');
        targetMetaSelect[targetMetaSelect.length - 1].innerHTML = olderTargetMetaOptions;
    }
}

