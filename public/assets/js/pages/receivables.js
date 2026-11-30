const receivableSearch = document.getElementById('receivable-search');
const receivableRows = Array.from(document.querySelectorAll('.receivables-table tbody tr[data-customer-search]'));
const emptySearchRow = document.getElementById('receivable-search-empty');

if (receivableSearch && emptySearchRow) {
    receivableSearch.addEventListener('input', () => {
        const term = receivableSearch.value.trim().toLocaleLowerCase('id-ID');
        let visibleCount = 0;

        receivableRows.forEach(row => {
            const matches = row.dataset.customerSearch.toLocaleLowerCase('id-ID').includes(term);
            row.hidden = !matches;
            if (matches) visibleCount++;
        });

        emptySearchRow.hidden = term === '' || visibleCount > 0 || receivableRows.length === 0;
    });
}

document.querySelectorAll('.payment-form').forEach(form => {
    const method = form.querySelector('[name="payment_method"]');
    const account = form.querySelector('[name="cash_account_id"]');
    function syncAccount() {
        Array.from(account.options).forEach(option => {
            option.hidden = option.dataset.type !== (method.value === 'TUNAI' ? 'TUNAI' : 'BANK');
            option.disabled = option.hidden;
        });
        if (account.options[account.selectedIndex]?.disabled) {
            const available = Array.from(account.options).find(option => !option.disabled);
            if (available) account.value = available.value;
        }
        account.disabled = !Array.from(account.options).some(option => !option.disabled);
    }
    method.addEventListener('change', syncAccount);
    syncAccount();
});
