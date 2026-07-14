<script>
function bindSystemToggleForms(selector) {
    document.querySelectorAll(selector || '.toggle-status-form').forEach(function(form) {
        var button = form.querySelector('button[type="button"]');
        var activating = button.querySelector('i').classList.contains('fa-toggle-on');
        var today = new Date().toISOString().slice(0, 10);

        button.addEventListener('click', function () {
            if (!activating) {
                Swal.fire({
                    title: 'Inativar sistema?',
                    text: 'O sistema ficará inativo.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#273F5B',
                    cancelButtonColor: '#79747E',
                    confirmButtonText: 'Inativar',
                    cancelButtonText: 'Cancelar'
                }).then((result) => {
                    if (result.isConfirmed) {
                        form.submit();
                    }
                });

                return;
            }

            var lastDeadline = form.dataset.prazoAtivacao;
            var prefill = lastDeadline && lastDeadline >= today ? lastDeadline : today;

            Swal.fire({
                title: 'Ativar sistema?',
                text: 'Informe o prazo de ativação.',
                icon: 'warning',
                input: 'date',
                inputValue: prefill,
                inputAttributes: { min: today },
                showCancelButton: true,
                confirmButtonColor: '#273F5B',
                cancelButtonColor: '#79747E',
                confirmButtonText: 'Ativar',
                cancelButtonText: 'Cancelar',
                inputValidator: function (value) {
                    if (!value) {
                        return 'Informe o prazo de ativação';
                    }
                    if (value < today) {
                        return 'A data não pode ser retroativa';
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.querySelector('.activation-deadline-input').value = result.value;
                    form.submit();
                }
            });
        });
    });
}
</script>
