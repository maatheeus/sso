<script>
function openBulkSystemsStatusModal(systems, onConfirm) {
    if (!systems || systems.length === 0) {
        Swal.fire({ icon: 'info', title: 'Nenhum sistema', text: 'Esta empresa não possui sistemas cadastrados.' });
        return;
    }

    var today = new Date().toISOString().slice(0, 10);

    var checkboxesHtml = systems.map(function (system) {
        var statusLabel = system.status ? 'Ativo' : 'Inativo';
        var statusColor = system.status ? '#15803d' : '#b91c1c';

        return '<label style="display:flex;align-items:center;gap:8px;text-align:left;padding:6px 0;">' +
            '<input type="checkbox" class="bulk-status-checkbox" value="' + system.id + '" data-status="' + system.status + '"> ' +
            system.label +
            ' <span style="font-size:11px;color:' + statusColor + ';">(' + statusLabel + ')</span>' +
            '</label>';
    }).join('');

    Swal.fire({
        title: 'Gerenciar sistemas',
        html:
            '<div style="max-height:280px;overflow-y:auto;text-align:left;">' + checkboxesHtml + '</div>' +
            '<div id="bulk-activation-deadline-wrapper" style="margin-top:12px;text-align:left;display:none;">' +
                '<label style="display:block;font-size:13px;margin-bottom:4px;color:#49454F;">Prazo de ativação</label>' +
                '<input type="date" id="bulk-activation-deadline" style="width:100%;padding:8px;border:1px solid #79747E;border-radius:8px;">' +
            '</div>',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#273F5B',
        cancelButtonColor: '#79747E',
        confirmButtonText: 'Salvar',
        cancelButtonText: 'Cancelar',
        didOpen: function () {
            var wrapper = document.getElementById('bulk-activation-deadline-wrapper');
            var deadlineInput = document.getElementById('bulk-activation-deadline');
            deadlineInput.min = today;
            deadlineInput.value = today;

            function updateWrapperVisibility() {
                var needsDeadline = Array.from(document.querySelectorAll('.bulk-status-checkbox:checked'))
                    .some(function (el) { return el.dataset.status === '0'; });
                wrapper.style.display = needsDeadline ? 'block' : 'none';
            }

            document.querySelectorAll('.bulk-status-checkbox').forEach(function (checkbox) {
                checkbox.addEventListener('change', updateWrapperVisibility);
            });
        },
        preConfirm: function () {
            var checked = Array.from(document.querySelectorAll('.bulk-status-checkbox:checked'));

            if (checked.length === 0) {
                Swal.showValidationMessage('Selecione ao menos um sistema');
                return false;
            }

            var needsDeadline = checked.some(function (el) { return el.dataset.status === '0'; });
            var deadlineValue = document.getElementById('bulk-activation-deadline').value;

            if (needsDeadline && !deadlineValue) {
                Swal.showValidationMessage('Informe o prazo de ativação');
                return false;
            }

            if (needsDeadline && deadlineValue < today) {
                Swal.showValidationMessage('A data não pode ser retroativa');
                return false;
            }

            return {
                ids: checked.map(function (el) { return el.value; }),
                deadline: needsDeadline ? deadlineValue : null
            };
        }
    }).then(function (result) {
        if (result.isConfirmed) {
            onConfirm(result.value.ids, result.value.deadline);
        }
    });
}
</script>
