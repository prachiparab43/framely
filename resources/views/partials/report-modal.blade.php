<div class="modal fade" id="reportModal" tabindex="-1" aria-labelledby="reportModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('reports.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="reportable_type" id="report-type-input" value="post">
            <input type="hidden" name="reportable_id" id="report-id-input" value="">

            <div class="modal-header">
                <h2 class="modal-title h6 fw-bold" id="reportModalLabel">Report Content</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="report-reason" class="form-label small fw-medium">Reason</label>
                    <select id="report-reason" name="reason" class="form-select" required>
                        <option value="spam">Spam</option>
                        <option value="harassment">Harassment or bullying</option>
                        <option value="hate_speech">Hate speech</option>
                        <option value="nudity">Inappropriate content</option>
                        <option value="misinformation">Misinformation</option>
                        <option value="other">Other</option>
                    </select>
                </div>
                <div>
                    <label for="report-details" class="form-label small fw-medium">Additional details (optional)</label>
                    <textarea id="report-details" name="details" rows="3" maxlength="1000" class="form-control" placeholder="Share context for review..."></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-light btn-sm opacity-75" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger btn-sm">Submit Report</button>
            </div>
        </form>
    </div>
</div>
