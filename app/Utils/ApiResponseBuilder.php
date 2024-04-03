<?php


namespace App\Utils;


class ApiResponseBuilder implements ApiResponse
{
    /**
     * @var mixed
     */
    private $data;
    /**
     * @var bool
     */
    private $status;
    /**
     * @var int
     */
    private $per_page;
    /**
     * @var int
     */
    private $current_page;
    /**
     * @var int
     */
    private $total;
    /**
     * @var int
     */
    private $status_code;

    /**
     * ApiResponseBuilder constructor.
     */
    public function __construct()
    {
    }

    /**
     * @return mixed
     */
    public function getData()
    {
        return $this->data;
    }

    /**
     * @return bool
     */
    public function getStatus()
    {
        return $this->status;
    }

    /**
     * @return int
     */
    public function getPerPage()
    {
        return $this->per_page;
    }

    /**
     * @return int
     */
    public function getCurrentPage()
    {
        return $this->current_page;
    }

    /**
     * @return int
     */
    public function getTotal()
    {
        return $this->total;
    }

    public function getStatusCode()
    {
        return $this->status_code;
    }

    public function setData(mixed $mixed)
    {
        $this->data = $mixed;
        return $this;
    }

    public function setStatus(bool $status)
    {
        $this->status = $status;
        return $this;
    }

    public function setCurrentPage(int $current_page)
    {
        $this->current_page = $current_page;
        return $this;
    }

    public function setPerPage(int $per_page)
    {
        $this->per_page = $per_page;
        return $this;
    }

    public function setTotal(int $total)
    {
        $this->total = $total;
        return $this;
    }
    public function setStatusCode(int $status_code)
    {
        $this->status_code = $status_code;
        return $this;
    }

    public function build(): array
    {
        $props = get_object_vars($this);
        $bag = [];
        foreach ($props as $key => $val)
        {
            if (isset($val)){
                $bag[$key] = $val;
            }
        }

        return $bag;
    }

    public function setPaginator(\Illuminate\Pagination\LengthAwarePaginator $paginator)
    {
        return $this->setPerPage($paginator->perPage())
            ->setTotal($paginator->total())
            ->setCurrentPage($paginator->currentPage())
            ->setData($paginator->items());
    }

    public function response(array $headers = [])
    {
        return response($this->build(), $this->getStatusCode(), $headers);
    }
}
