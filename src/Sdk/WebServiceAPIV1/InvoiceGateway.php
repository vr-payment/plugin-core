<?php

declare(strict_types=1);

namespace VRPayment\PluginCore\Sdk\WebServiceAPIV1;

use VRPayment\PluginCore\Localization\LocalizedString;
use VRPayment\PluginCore\Log\DomainLoggerTrait;
use VRPayment\PluginCore\Log\LogContext;
use VRPayment\PluginCore\Log\LoggerInterface;
use VRPayment\PluginCore\Sdk\InvoiceMapperTrait;
use VRPayment\PluginCore\Sdk\SdkProvider;
use VRPayment\PluginCore\SharedKernel\RequestHeaderAwareTrait;
use VRPayment\PluginCore\Transaction\Invoice\Exception\InvoiceException;
use VRPayment\PluginCore\Transaction\Invoice\Invoice;
use VRPayment\PluginCore\Transaction\Invoice\InvoiceCollection;
use VRPayment\PluginCore\Transaction\Invoice\InvoiceGatewayInterface;
use VRPayment\PluginCore\Transaction\Invoice\InvoiceSearchCriteria;
use VRPayment\Sdk\ApiException;
use VRPayment\Sdk\Service\TransactionInvoiceService as SdkTransactionInvoiceService;

#[LogContext(domain: 'transaction', subdomain: 'invoice')]
class InvoiceGateway implements InvoiceGatewayInterface
{
    use DomainLoggerTrait;
    use InvoiceMapperTrait;
    use RequestHeaderAwareTrait;

    public function __construct(
        private SdkProvider $sdkProvider,
        LoggerInterface $logger,
    ) {
        $this->initializeLogger($logger);
    }

    public function find(int $spaceId, int $invoiceId): ?Invoice
    {
        $this->logger->debug('Gateway: Finding transaction invoice.', [
            'invoiceId' => $invoiceId,
            'spaceId' => $spaceId,
        ]);

        try {
            $sdkInvoice = $this->sdkProvider->getService(SdkTransactionInvoiceService::class)->read($spaceId, $invoiceId);

            // The V1 API returns an empty model instead of a 404 for unknown IDs.
            if ($sdkInvoice->getId() === null) {
                $this->logger->debug('Gateway: Transaction invoice not found.', [
                    'invoiceId' => $invoiceId,
                    'spaceId' => $spaceId,
                ]);
                return null;
            }

            return $this->mapToInvoice($sdkInvoice);
        } catch (\Throwable $e) {
            if ($e instanceof ApiException && $e->getCode() === 404) {
                $this->logger->debug('Gateway: Transaction invoice not found.', [
                    'invoiceId' => $invoiceId,
                    'spaceId' => $spaceId,
                ]);
                return null;
            }

            $this->logger->error('Gateway: Failed to find transaction invoice.', [
                'exception' => $e,
                'invoiceId' => $invoiceId,
                'spaceId' => $spaceId,
            ]);
            throw SdkProvider::wrapException(
                $e,
                InvoiceException::class,
                'read',
                ['spaceId' => $spaceId, 'invoiceId' => $invoiceId],
                'An error occurred while retrieving the transaction invoice.',
            );
        }
    }

    public function get(int $spaceId, int $invoiceId): Invoice
    {
        $this->logger->debug('Gateway: Reading transaction invoice.', [
            'invoiceId' => $invoiceId,
            'spaceId' => $spaceId,
        ]);

        try {
            $sdkInvoice = $this->sdkProvider->getService(SdkTransactionInvoiceService::class)->read($spaceId, $invoiceId);

            // The V1 API returns an empty model instead of a 404 for unknown IDs.
            if ($sdkInvoice->getId() === null) {
                throw new InvoiceException(
                    "Transaction invoice {$invoiceId} not found in space {$spaceId}.",
                    new LocalizedString('The transaction invoice could not be found.'),
                );
            }

            return $this->mapToInvoice($sdkInvoice);
        } catch (InvoiceException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->error('Gateway: Failed to read transaction invoice.', [
                'exception' => $e,
                'invoiceId' => $invoiceId,
                'spaceId' => $spaceId,
            ]);
            throw SdkProvider::wrapException(
                $e,
                InvoiceException::class,
                'read',
                ['spaceId' => $spaceId, 'invoiceId' => $invoiceId],
                'An error occurred while retrieving the transaction invoice.',
            );
        }
    }

    public function search(int $spaceId, InvoiceSearchCriteria $criteria): InvoiceCollection
    {
        $this->logger->debug('Gateway: Searching transaction invoices.', ['spaceId' => $spaceId]);

        $query = EntityQueryBuilder::build(
            $criteria->limit,
            $criteria->sortField,
            $criteria->sortOrder,
            $criteria->filters,
        );

        try {
            $results = $this->sdkProvider->getService(SdkTransactionInvoiceService::class)->search($spaceId, $query);
            return new InvoiceCollection(...array_map([$this, 'mapToInvoice'], $results));
        } catch (\Throwable $e) {
            $this->logger->error('Gateway: Failed to search transaction invoices.', [
                'exception' => $e,
                'spaceId' => $spaceId,
            ]);
            throw SdkProvider::wrapException(
                $e,
                InvoiceException::class,
                'search',
                ['spaceId' => $spaceId],
                'An error occurred while searching transaction invoices.',
            );
        }
    }
}
